// Animaciones de trazo SVG para iconos de toast (las transiciones de caja viven en resources/css/app.css)
export const injectToastStyles = () => {
  if (document.getElementById('toast-immutable-styles')) return;

  const styleEl = document.createElement('style');
  styleEl.id = 'toast-immutable-styles';
  styleEl.textContent = `
    @keyframes drawLine24 {
      0% { stroke-dashoffset: 24; }
      100% { stroke-dashoffset: 0; }
    }
    @keyframes drawLine60 {
      0% { stroke-dashoffset: 60; }
      100% { stroke-dashoffset: 0; }
    }
    @keyframes drawLine75 {
      0% { stroke-dashoffset: 75; }
      100% { stroke-dashoffset: 0; }
    }
    @keyframes popIn {
      0% { opacity: 0; }
      100% { opacity: 1; }
    }
    @keyframes shake {
      0%, 100% { transform: translateX(0); }
      25%, 75% { transform: translateX(-2px); }
      50% { transform: translateX(2px); }
    }
    .toast-draw-check { stroke-dasharray: 24; stroke-dashoffset: 24; animation: drawLine24 0.35s ease-in-out forwards; }
    .toast-draw-x1 { stroke-dasharray: 18; stroke-dashoffset: 18; animation: drawLine24 0.2s ease-in-out forwards; }
    .toast-draw-x2 { stroke-dasharray: 18; stroke-dashoffset: 18; animation: drawLine24 0.2s ease-in-out 0.15s forwards; }
    .toast-draw-triangle { stroke-dasharray: 75; stroke-dashoffset: 75; animation: drawLine75 0.4s ease-in-out forwards; }
    .toast-draw-circle { stroke-dasharray: 60; stroke-dashoffset: 60; animation: drawLine60 0.4s ease-in-out forwards; }
    .toast-pop { animation: popIn 0.2s ease-out forwards; }
    .toast-shake { animation: shake 0.3s ease-in-out forwards; }
  `;
  document.head.appendChild(styleEl);
};
