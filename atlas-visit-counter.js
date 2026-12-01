(() => {
  if (location.protocol !== 'https:' && location.protocol !== 'http:') return;
  const footer = document.getElementById('atlas-visit-footer');
  const output = document.getElementById('atlas-visit-total');
  if (!footer || !output) return;

  const endpoint = new URL('atlas-visit-counter.php', document.currentScript.src);
  const recordVisit = async () => {
    try {
      const response = await fetch(endpoint, {
        method: 'POST',
        body: new URLSearchParams({ page: 'atlas' }),
        credentials: 'omit',
        keepalive: true,
      });
      if (!response.ok) return;
      const { total } = await response.json();
      if (!Number.isSafeInteger(total) || total < 1) return;
      output.textContent = new Intl.NumberFormat().format(total);
      footer.hidden = false;
    } catch {
      // The atlas remains usable when the count cannot be loaded.
    }
  };

  if (document.prerendering) {
    document.addEventListener('prerenderingchange', recordVisit, { once: true });
  } else {
    recordVisit();
  }
})();
