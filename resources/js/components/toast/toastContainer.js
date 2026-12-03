// Crear contenedor para el toast si no existe y promoverlo al Top Layer (popover) para que siempre quede encima de <dialog>
export const createContainer = (position) => {
  const containerId = "toast-container-" + position;
  let container = document.getElementById(containerId);

  if (!container) {
    container = document.createElement("div");
    container.id = containerId;
    if (typeof container.showPopover === "function") {
      container.setAttribute("popover", "manual");
    }

    const positionClasses = {
      "top-center":
        "top: 20px; left: 50%; transform: translateX(-50%); align-items: center;",
      "top-right": "top: 20px; right: 20px; align-items: flex-end;",
      "top-left": "top: 20px; left: 20px; align-items: flex-start;",
      "bottom-center":
        "bottom: 20px; left: 50%; transform: translateX(-50%); align-items: center;",
      "bottom-right": "bottom: 20px; right: 20px; align-items: flex-end;",
      "bottom-left": "bottom: 20px; left: 20px; align-items: flex-start;",
    };

    container.style.cssText =
      "position: fixed; inset: auto; margin: 0; border: 0; background: transparent; overflow: visible; z-index: 9999; display: flex; flex-direction: column; gap: 10px; pointer-events: none; max-width: 380px; width: 100%; padding: 0 16px; box-sizing: border-box; " +
      (positionClasses[position] || positionClasses["top-center"]);
    document.body.appendChild(container);
  }

  // Re-promover al tope del Top Layer para garantizar visibilidad sobre cualquier <dialog open>
  if (typeof container.showPopover === "function") {
    try {
      if (container.matches?.(":popover-open")) {
        container.hidePopover();
      }
      container.showPopover();
    } catch {
      // Respaldo silencioso si el navegador no soporta popover
    }
  }

  return container;
};
