/* Old builder links (sales/?deal=ID&mode=offer|contract, sales/?standard=1) open the same place inside the app. */
(function () {
  const q = new URLSearchParams(location.search), id = q.get('deal'), mode = q.get('mode') === 'contract' ? 'contract' : 'offer';
  const to = q.has('standard') ? '#/deals/standard' + (q.get('mode') === 'contract' ? '/contract' : '')
    : /^\d+$/.test(id || '') ? '#/deals/' + id + '/' + mode : '#/deals';
  location.replace('../' + to);
})();
