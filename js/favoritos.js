function getFavoritos() {
  const c = document.cookie.split('; ').find(x => x.startsWith('favoritos='));
  if (!c) return [];
  try { return JSON.parse(decodeURIComponent(c.split('=')[1])); }
  catch { return []; }
}

function guardarFavoritos(lista) {
  document.cookie = 'favoritos=' + encodeURIComponent(JSON.stringify(lista)) +
    '; max-age=' + (60 * 60 * 24 * 365) + '; path=/; SameSite=Lax';
}

function toggleFavorito(id) {
  let lista = getFavoritos();
  lista = lista.includes(id) ? lista.filter(x => x !== id) : [...lista, id];
  guardarFavoritos(lista);
  actualizarCorazones();
}

function actualizarCorazones() {
  const lista = getFavoritos();
  document.querySelectorAll('[data-fav-id]').forEach(btn => {
    const esFav = lista.includes(Number(btn.dataset.favId));
    const icono = btn.querySelector('i');
    icono.classList.toggle('bi-heart-fill', esFav);
    icono.classList.toggle('bi-heart', !esFav);
  });
}

document.addEventListener('DOMContentLoaded', actualizarCorazones);