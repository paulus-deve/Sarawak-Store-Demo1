(() => {
  const $ = (selector, scope = document) => scope.querySelector(selector);
  const $$ = (selector, scope = document) => [...scope.querySelectorAll(selector)];
  let toastTimer;
  function toast(message) {
    let el = $('#site-toast');
    if (!el) { el = document.createElement('div'); el.id = 'site-toast'; el.className = 'toast'; el.setAttribute('role','status'); el.setAttribute('aria-live','polite'); document.body.appendChild(el); }
    el.textContent = message; el.classList.add('show'); clearTimeout(toastTimer); toastTimer = setTimeout(() => el.classList.remove('show'), 2300);
  }
  function getBag() { try { return JSON.parse(localStorage.getItem('sm-demo-bag') || '{}'); } catch (e) { return {}; } }
  function saveBag(bag) { localStorage.setItem('sm-demo-bag', JSON.stringify(bag)); updateBagCount(); }
  function updateBagCount() { const bag = getBag(); const count = Object.values(bag).reduce((sum, item) => sum + Number(item.qty || 0), 0); $$('[data-cart-count]').forEach(el => el.textContent = count); }
  $$('[data-add-to-cart]').forEach(button => button.addEventListener('click', () => {
    const id = String(button.dataset.id); const qtyInput = button.dataset.qtyInput ? $('#' + button.dataset.qtyInput) : null;
    const qty = Math.max(1, Number(qtyInput?.value || 1)); const bag = getBag();
    bag[id] = bag[id] || { name: button.dataset.name, qty: 0 }; bag[id].qty += qty; saveBag(bag); toast(`${button.dataset.name} added to your demo bag.`);
  }));
  updateBagCount();

  const menuButton = $('.menu-toggle'); const nav = $('#primary-nav');
  menuButton?.addEventListener('click', () => { const open = nav.classList.toggle('open'); menuButton.setAttribute('aria-expanded', String(open)); menuButton.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation'); });
  $$('.primary-nav a').forEach(link => link.addEventListener('click', () => { nav?.classList.remove('open'); menuButton?.setAttribute('aria-expanded','false'); }));

  const themeButton = $('.theme-toggle');
  themeButton?.addEventListener('click', () => { const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark'; document.documentElement.dataset.theme = next; try { localStorage.setItem('sm-theme', next); } catch (e) {} toast(`${next === 'dark' ? 'Dark' : 'Light'} theme enabled.`); });

  const form = $('#product-search-form'); const grid = $('#product-grid');
  if (form && grid) {
    const search = $('#product-search'); const sort = $('#sort-products'); const count = $('#result-count'); const status = $('#search-status'); const empty = $('#empty-state');
    let requestController = null;
    const selectedCategory = () => $('input[name="category"]:checked')?.value || '';
    const escapeHtml = value => String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    function card(product) { return `<article class="product-card" data-product-card><a class="product-image" href="product-details.php?id=${Number(product.id)}"><img src="${escapeHtml(product.image)}" alt="${escapeHtml(product.alt || product.name)}" loading="lazy"><span class="product-badge">${escapeHtml(product.badge || 'Local find')}</span></a><div class="product-info"><span class="product-category">${escapeHtml(product.category)}</span><h3><a href="product-details.php?id=${Number(product.id)}">${escapeHtml(product.name)}</a></h3><div class="product-card-bottom"><strong>RM ${Number(product.price).toFixed(2)}</strong><button class="add-button" type="button" data-add-to-cart data-id="${Number(product.id)}" data-name="${escapeHtml(product.name)}" aria-label="Add ${escapeHtml(product.name)} to demo bag">+</button></div></div></article>`; }
    async function loadProducts() {
      const params = new URLSearchParams({ q: search.value.trim(), category: selectedCategory(), sort: sort.value });
      status.textContent = 'Loading products…'; grid.setAttribute('aria-busy','true');
      requestController?.abort(); requestController = new AbortController();
      try {
        const response = await fetch(`api/products.php?${params.toString()}`, { headers: { 'Accept': 'application/json' }, signal: requestController.signal });
        if (!response.ok) throw new Error('Unable to load products');
        const data = await response.json(); if (!data.success || !Array.isArray(data.products)) throw new Error('Unexpected response');
        grid.innerHTML = data.products.map(card).join(''); count.textContent = `${data.count} ${data.count === 1 ? 'item' : 'items'}`; empty.hidden = data.count !== 0; status.textContent = `Showing ${data.count} matching ${data.count === 1 ? 'product' : 'products'}.`;
        $$('[data-add-to-cart]', grid).forEach(button => button.addEventListener('click', () => { const bag = getBag(); const id = String(button.dataset.id); bag[id] = bag[id] || {name:button.dataset.name,qty:0}; bag[id].qty += 1; saveBag(bag); toast(`${button.dataset.name} added to your demo bag.`); }));
      } catch (error) { if (error.name !== 'AbortError') { status.textContent = 'Could not load products. Please refresh and try again.'; toast('Product search is temporarily unavailable.'); } }
      finally { grid.removeAttribute('aria-busy'); }
    }
    let debounceTimer; search.addEventListener('input', () => { clearTimeout(debounceTimer); debounceTimer = setTimeout(loadProducts, 250); });
    form.addEventListener('submit', event => { event.preventDefault(); loadProducts(); });
    sort.addEventListener('change', loadProducts); $$('input[name="category"]').forEach(input => input.addEventListener('change', loadProducts));
    $('#clear-filters')?.addEventListener('click', () => { search.value = ''; sort.value = 'featured'; const all = $('input[name="category"][value=""]'); if (all) all.checked = true; loadProducts(); });
    const initialCategory = new URLSearchParams(location.search).get('category'); if (initialCategory) { const radio = $$('input[name="category"]').find(input => input.value === initialCategory); if (radio) { radio.checked = true; loadProducts(); } }
  }
})();
