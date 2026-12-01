export class Solicitud {
  static controladores = new Map();
  static peticionesEnVuelo = new Map();
  static cacheRespuestas = new Map();
  static DEFAULT_TIMEOUT_MS = 25000;

  static construirUrl(url, params) {
    if (!params || typeof params !== 'object') return url;
    const search = new URLSearchParams();
    Object.entries(params).forEach(([clave, valor]) => {
      if (valor !== undefined && valor !== null) {
        search.append(clave, String(valor));
      }
    });
    const query = search.toString();
    if (!query) return url;
    return `${url}${url.includes('?') ? '&' : '?'}${query}`;
  }

  static extraerMensajeError(data) {
    if (!data || typeof data !== 'object') return '';
    if (typeof data.message === 'string' && data.message) return data.message;
    if (typeof data.error === 'string' && data.error) return data.error;

    if (data.errors && typeof data.errors === 'object') {
      const primerError = Object.values(data.errors)[0];
      if (Array.isArray(primerError) && typeof primerError[0] === 'string') {
        return primerError[0];
      }
      if (typeof primerError === 'string') {
        return primerError;
      }
    }
    return '';
  }

  static combinarSenales(claveCancelacion, signalExterna, timeoutMs) {
    let controladorCancelacion = null;
    if (claveCancelacion) {
      const anterior = this.controladores.get(claveCancelacion);
      if (anterior) anterior.abort();
      controladorCancelacion = new AbortController();
      this.controladores.set(claveCancelacion, controladorCancelacion);
    }

    const controladorTimeout = timeoutMs > 0 ? new AbortController() : null;
    const timerTimeout = controladorTimeout
      ? setTimeout(() => controladorTimeout.abort(new DOMException('TimeoutError', 'TimeoutError')), timeoutMs)
      : null;

    const senales = [signalExterna, controladorCancelacion?.signal, controladorTimeout?.signal].filter(Boolean);
    let signalFinal;
    const limpiezas = [];

    if (senales.length === 1) {
      signalFinal = senales[0];
    } else if (senales.length > 1) {
      if (typeof AbortSignal !== 'undefined' && typeof AbortSignal.any === 'function') {
        signalFinal = AbortSignal.any(senales);
      } else {
        const controladorCompuesto = new AbortController();
        senales.forEach((senalActual) => {
          if (senalActual.aborted) {
            controladorCompuesto.abort(senalActual.reason);
            return;
          }
          const alAbortar = () => controladorCompuesto.abort(senalActual.reason);
          senalActual.addEventListener('abort', alAbortar, { once: true });
          limpiezas.push(() => senalActual.removeEventListener('abort', alAbortar));
        });
        signalFinal = controladorCompuesto.signal;
      }
    }

    return {
      signal: signalFinal,
      controladorCancelacion,
      limpiar: () => {
        if (timerTimeout) clearTimeout(timerTimeout);
        limpiezas.forEach((liberar) => liberar());
      },
    };
  }

  static invalidarCache(prefijoUrl = '') {
    if (!prefijoUrl) {
      this.cacheRespuestas.clear();
      return;
    }
    for (const claveUrl of this.cacheRespuestas.keys()) {
      if (claveUrl.startsWith(prefijoUrl)) {
        this.cacheRespuestas.delete(claveUrl);
      }
    }
  }

  static async request(url, options = {}) {
    const {
      params,
      claveCancelacion,
      redirigirSi401 = true,
      signal: signalExterna,
      headers: headersOpcionales,
      timeoutMs = this.DEFAULT_TIMEOUT_MS,
      cacheTtlMs: _cacheTtlMs,
      ...restOptions
    } = options;

    let body = restOptions.body;
    const esFormData = typeof FormData !== 'undefined' && body instanceof FormData;
    const defaultHeaders = { Accept: 'application/json' };

    if (!esFormData) {
      defaultHeaders['Content-Type'] = 'application/json';
      if (body && typeof body === 'object') {
        body = JSON.stringify(body);
      }
    }

    const headersCombinados = { ...defaultHeaders, ...(headersOpcionales || {}) };
    if (esFormData) delete headersCombinados['Content-Type'];

    const { signal, controladorCancelacion, limpiar } = this.combinarSenales(
      claveCancelacion,
      signalExterna,
      timeoutMs
    );
    const urlFinal = this.construirUrl(url, params);

    try {
      const response = await fetch(urlFinal, {
        ...restOptions,
        headers: headersCombinados,
        body,
        signal,
      });

      if (response.status === 401 && redirigirSi401) {
        window.location.href = '/autenticacion';
        return { ok: false, status: 401, aborted: false, data: null, message: 'Sesión expirada' };
      }

      let data = null;
      const contentType = response.headers.get('content-type') || '';
      if (contentType.includes('application/json')) {
        try {
          data = await response.json();
        } catch {
          data = null;
        }
      }

      const mensajeError = this.extraerMensajeError(data);

      return {
        ok: response.ok,
        status: response.status,
        aborted: false,
        data,
        message: mensajeError || (response.ok ? 'Éxito' : 'Error en la solicitud'),
      };
    } catch (error) {
      if (error?.name === 'AbortError') {
        return { ok: false, status: 0, aborted: true, data: null, message: 'Solicitud cancelada' };
      }

      if (error?.name === 'TimeoutError') {
        return { ok: false, status: 408, aborted: false, data: null, message: 'La solicitud excedió el tiempo de espera.' };
      }

      return { ok: false, status: 500, aborted: false, data: null, message: 'Error de red' };
    } finally {
      limpiar();
      if (claveCancelacion && this.controladores.get(claveCancelacion) === controladorCancelacion) {
        this.controladores.delete(claveCancelacion);
      }
    }
  }

  static async get(url, options = {}) {
    const cacheTtlMs = Number(options?.cacheTtlMs || 0);
    const urlFinal = this.construirUrl(url, options?.params);

    if (cacheTtlMs > 0) {
      const entradaCache = this.cacheRespuestas.get(urlFinal);
      if (entradaCache && Date.now() < entradaCache.expiraEn) {
        return { ...entradaCache.respuesta };
      }
    }

    const puedeDeduplicar = !options?.claveCancelacion && !options?.signal;
    if (puedeDeduplicar && this.peticionesEnVuelo.has(urlFinal)) {
      return this.peticionesEnVuelo.get(urlFinal);
    }

    const promesa = this.request(url, { ...options, method: 'GET' })
      .then((respuesta) => {
        if (cacheTtlMs > 0 && respuesta.ok) {
          if (this.cacheRespuestas.size >= 60) {
            const primeraClave = this.cacheRespuestas.keys().next().value;
            this.cacheRespuestas.delete(primeraClave);
          }
          this.cacheRespuestas.set(urlFinal, {
            expiraEn: Date.now() + cacheTtlMs,
            respuesta,
          });
        }
        return respuesta;
      })
      .finally(() => {
        if (puedeDeduplicar && this.peticionesEnVuelo.get(urlFinal) === promesa) {
          this.peticionesEnVuelo.delete(urlFinal);
        }
      });

    if (puedeDeduplicar) {
      this.peticionesEnVuelo.set(urlFinal, promesa);
    }

    return promesa;
  }

  static post(url, data, options = {}) {
    return this.request(url, { ...options, method: 'POST', body: data });
  }

  static put(url, data, options = {}) {
    return this.request(url, { ...options, method: 'PUT', body: data });
  }

  static delete(url, options = {}) {
    return this.request(url, { ...options, method: 'DELETE' });
  }

  static async all(urls = [], opciones = {}) {
    const resultados = await Promise.allSettled(urls.map((url) => this.get(url, opciones)));
    return resultados.map((resultado) =>
      resultado.status === 'fulfilled'
        ? resultado.value
        : { ok: false, status: 500, aborted: false, data: null, message: 'Falló la promesa' }
    );
  }
}
