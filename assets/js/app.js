document.addEventListener('submit', function (ev) {
  var msg = ev.target.dataset.confirm;
  if (msg && !confirm(msg)) ev.preventDefault();
});
