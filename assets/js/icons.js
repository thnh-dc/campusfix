/* Thư viện helper gọi icon từ SVG Sprite (assets/icons/sprite.svg) */
function svgIcon(name, cls = '', size = 16) {
  const safeName = String(name || '').replace(/[^a-z0-9-]/gi, '');
  const c = ('svg-icon ' + cls).trim();
  return `<svg class="${c}" width="${size}" height="${size}" aria-hidden="true"><use href="assets/icons/sprite.svg#icon-${safeName}"></use></svg>`;
}
