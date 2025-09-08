document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-stars]').forEach(container => {
    const input = document.querySelector(container.dataset.stars);
    container.querySelectorAll('.star').forEach((s, idx, arr) => {
      s.addEventListener('click', () => {
        const val = idx + 1;
        input.value = val;
        arr.forEach((x,i)=>x.classList.toggle('checked', i < val));
      });
    });
  });
});
