/* 7FC - main behaviour. Hash routing (#menu, #reviews, ...), menu
   and cart, checkout with saved addresses, tracking, reviews and
   the staff panel. AJAX: JSON from api.php, XML for the special. */
const state = { items: [], zones: {}, tables: [], category: "All",
  search: "", cart: {}, stars: 5, type: "delivery", trackTimer: null };
const el = id => document.getElementById(id);
const esc = t => String(t ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;")
  .replace(/>/g, "&gt;").replace(/"/g, "&quot;");
const egp = n => "EGP " + Number(n).toFixed(2);
const api = (action, data) => fetch("api.php?action=" + action, data
  ? { method: "POST", headers: { "Content-Type": "application/json" },
      body: JSON.stringify(data) } : undefined).then(r => r.json());
const on = (root, selector, event, fn) =>
  root.querySelectorAll(selector).forEach(node =>
    node.addEventListener(event, () => fn(node)));
function toast(message) {
  el("toast").textContent = message; el("toast").className = "";
  setTimeout(() => el("toast").className = "hidden", 2200);
}

/* Routing and theme */
const PAGES = ["welcome", "menu", "reviews", "checkout", "track", "staff-login", "staff"];
function openPage(page) {
  if (!PAGES.includes(page)) page = "welcome";
  PAGES.forEach(name => el("page-" + name).className =
    "page" + (name === page ? "" : " hidden"));
  document.querySelectorAll(".nav-btn[data-page]").forEach(btn =>
    btn.classList.toggle("active", btn.dataset.page === page));
  if (location.hash !== "#" + page) location.hash = page;
  window.scrollTo(0, 0);
  if (page === "reviews") loadReviews();
  if (page === "checkout") { renderCheckout(); loadTables(); }
  if (page === "staff") loadStaff();
}
function setTheme(theme) {
  document.documentElement.dataset.theme = theme;
  el("theme-btn").textContent = theme === "dark" ? "Light" : "Dark";
  try { localStorage.setItem("7fc-theme", theme); } catch (e) { }
}

/* Menu and Today's Special (XML, parsed with DOMParser) */
async function loadMenu() {
  const data = await api("menu");
  state.items = data.items; state.zones = data.zones;
  renderCategories(); renderMenu(); renderAreas();
}
async function loadSpecial() {
  const text = await fetch("api.php?action=special").then(r => r.text());
  const doc = new DOMParser().parseFromString(text, "text/xml");
  const get = tag => doc.getElementsByTagName(tag)[0]?.textContent || "";
  if (!get("name")) return;
  const html = `<img src="${esc(get("image"))}" alt="${esc(get("name"))}" />
    <div><p class="tag">TODAY'S SPECIAL</p><h3>${esc(get("name"))}</h3>
    <p>${esc(get("story"))}</p>
    <p><strong>Made from:</strong> ${esc(get("ingredients"))}</p>
    <p class="price">${egp(get("price"))}</p>
    <button type="button" class="btn primary" data-add="${esc(get("id"))}">
      Add Special to Cart</button></div>`;
  ["special-banner", "special-banner-menu"].forEach(id => {
    el(id).innerHTML = html; bindAdd(el(id));
  });
}
const categories = () => ["All", ...new Set(state.items.map(i => i.category))];
function renderCategories() {
  el("category-pills").innerHTML = categories().map(cat =>
    `<button type="button" class="pill${cat === state.category ? " active" : ""}"
      data-cat="${esc(cat)}">${esc(cat)}</button>`).join("");
  on(el("category-pills"), "[data-cat]", "click", btn => {
    state.category = btn.dataset.cat; renderCategories(); renderMenu();
  });
}
const findItem = id => state.items.find(i => Number(i.id) === Number(id));
function dishCard(item) {
  const badges = [item.is_popular && '<span class="badge">Popular</span>',
    item.is_spicy && '<span class="badge spicy">Spicy</span>',
    !Number(item.available) && '<span class="badge sold">SOLD OUT</span>']
    .filter(Boolean).join(" ");
  return `<div class="menu-card${Number(item.available) ? "" : " sold-out"}"
      data-card="${item.id}">
    <div class="card-photo"><img src="${esc(item.image)}" alt="${esc(item.name)}" /></div>
    <div class="card-meta"><span class="name">${esc(item.name)}</span>
      <span class="price">${egp(item.price)}</span>
      <button type="button" class="btn primary small" data-add="${item.id}"
        ${Number(item.available) ? "" : 'disabled="disabled"'}>Add</button></div>
    <div class="flood"><h4>${esc(item.name)}</h4>${badges}
      <p>${esc(item.story)}</p>
      <p><strong>Made from:</strong> ${esc(item.ingredients)}</p>
      <p class="cta">Click to add to cart</p></div></div>`;
}
function renderMenu() {
  const items = state.items.filter(i =>
    (state.category === "All" || i.category === state.category) &&
    i.name.toLowerCase().includes(state.search.toLowerCase()));
  el("menu-grid").innerHTML = items.map(dishCard).join("");
  el("menu-empty").className = items.length ? "hidden" : "";
  bindAdd(el("menu-grid"));
  on(el("menu-grid"), "[data-card]", "click", card =>
    addToCart(Number(card.dataset.card)));
}
const bindAdd = root => on(root, "[data-add]", "click",
  btn => addToCart(Number(btn.dataset.add)));

/* Cart (minus becomes a trash button at quantity 1) */
const cartIds = () => Object.keys(state.cart);
const cartCount = () => cartIds().reduce((s, id) => s + state.cart[id], 0);
const cartSubtotal = () => cartIds().reduce((s, id) =>
  s + (findItem(id)?.price || 0) * state.cart[id], 0);
function addToCart(id) {
  const item = findItem(id);
  if (!item || !Number(item.available)) return;
  state.cart[id] = Math.min(20, (state.cart[id] || 0) + 1);
  renderCart(); toast(item.name + " added to cart");
}
function setQty(id, qty) {
  if (qty < 1) delete state.cart[id];
  else state.cart[id] = Math.min(20, qty);
  renderCart();
  if (location.hash === "#checkout") renderCheckout();
}
function cartLines(withButtons) {
  if (!cartIds().length) return "<p>Your cart is empty.</p>";
  return cartIds().map(id => {
    const item = findItem(id), qty = state.cart[id];
    const stepper = withButtons
      ? `<span class="qty"><button type="button" data-dec="${id}"
           title="${qty === 1 ? "Remove" : "Less"}">${qty === 1 ? "🗑" : "−"}</button>
         <strong>${qty}</strong>
         <button type="button" data-inc="${id}">+</button></span>`
      : `<strong>x${qty}</strong>`;
    return `<div class="cart-line"><span class="line-name">${esc(item.name)}</span>
      ${stepper}<span>${egp(item.price * qty)}</span></div>`;
  }).join("");
}
function bindQty(root) {
  on(root, "[data-inc]", "click", b => setQty(b.dataset.inc, state.cart[b.dataset.inc] + 1));
  on(root, "[data-dec]", "click", b => setQty(b.dataset.dec, state.cart[b.dataset.dec] - 1));
}
function renderCart() {
  const count = cartCount();
  el("nav-cart").textContent = el("floating-cart").textContent = `Cart (${count})`;
  el("menu-cart-btn").textContent = `Open Cart (${count})`;
  el("floating-cart").className = count ? "" : "hidden";
  el("cart-items").innerHTML = cartLines(true); bindQty(el("cart-items"));
  el("cart-totals").innerHTML = `<div class="row grand"><span>Subtotal</span>
    <span>${egp(cartSubtotal())}</span></div>`;
}
const openCart = () => { el("cart-overlay").className = ""; el("cart-drawer").className = ""; };
const closeCart = () => { el("cart-overlay").className = "hidden";
  el("cart-drawer").className = "hidden"; };

/* Checkout: type cards, saved addresses, floor plan, totals */
function renderAreas() {
  el("co-area").innerHTML = Object.entries(state.zones).map(([area, fee]) =>
    `<option value="${esc(area)}">${esc(area)} (fee ${egp(fee)})</option>`).join("");
}
const deliveryFee = () => state.type === "delivery"
  ? Number(state.zones[el("co-area").value] || 0) : 0;
function renderCheckout() {
  el("checkout-items").innerHTML = cartLines(true); bindQty(el("checkout-items"));
  document.querySelectorAll(".choice-card").forEach(card =>
    card.classList.toggle("selected", card.dataset.type === state.type));
  el("delivery-fields").className = state.type === "delivery" ? "" : "hidden";
  el("dinein-fields").className = state.type === "dine_in" ? "" : "hidden";
  el("pickup-note").className = state.type === "pickup" ? "hint" : "hint hidden";
  const titles = { delivery: "Delivery Details", dine_in: "Dine-In Reservation",
    pickup: "Pickup Details" };
  const buttons = { delivery: "Place Delivery Order", dine_in: "Reserve and Order",
    pickup: "Place Pickup Order" };
  el("checkout-title").textContent = titles[state.type];
  el("place-order").textContent = buttons[state.type];
  const subtotal = cartSubtotal(), fee = deliveryFee();
  el("checkout-totals").innerHTML =
    `<div class="row"><span>Subtotal</span><span>${egp(subtotal)}</span></div>` +
    (state.type === "delivery"
      ? `<div class="row"><span>Delivery fee</span><span>${egp(fee)}</span></div>` : "") +
    `<div class="row grand"><span>Total</span><span>${egp(subtotal + fee)}</span></div>`;
  previewTable();
}
async function loadSavedAddresses() {
  const phone = el("co-phone").value.trim();
  if (!checkPhone(phone).valid) return;
  const data = await api("addresses&phone=" + encodeURIComponent(phone));
  if (!data.ok || !data.addresses.length) {
    el("saved-addresses").innerHTML = "<p class=\"hint\">No saved addresses for this number yet.</p>";
    return;
  }
  el("saved-addresses").innerHTML = data.addresses.map(a =>
    `<button type="button" class="saved-chip" data-address='${esc(JSON.stringify(a))}'>
      <strong>${esc(a.label)}</strong> - ${esc(a.street)}, Building ${esc(a.building)}
      ${a.floor ? ", Floor " + esc(a.floor) : ""} (${esc(a.area)})</button>`).join("");
  on(el("saved-addresses"), "[data-address]", "click", chip => {
    const a = JSON.parse(chip.dataset.address);
    ["label", "area", "street", "building", "floor", "apartment", "landmark", "notes"]
      .forEach(key => el("co-" + key).value = a[key] || "");
    renderCheckout(); toast(a.label + " address filled in");
  });
}
async function loadTables() {
  const data = await api("tables");
  state.tables = data.tables; previewTable();
}
/* Same rule as the server: smallest table that fits, else combine two. */
function assignedTables(guests) {
  const free = state.tables.filter(t => t.status === "available")
    .sort((a, b) => a.seats - b.seats);
  const single = free.find(t => t.seats >= guests);
  if (single) return [single];
  for (let i = 0; i < free.length; i++)
    for (let j = i + 1; j < free.length; j++)
      if (free[i].seats + free[j].seats >= guests) return [free[i], free[j]];
  return [];
}
function previewTable() {
  const guests = Number(el("co-guests").value) || 0;
  const assigned = guests ? assignedTables(guests) : [];
  el("floor-plan").innerHTML = state.tables.map(t =>
    `<div class="floor-table ${esc(t.status)}${assigned.includes(t) ? " assigned" : ""}">
      <div class="tname">${esc(t.name)}</div><div>${t.seats} seats</div>
      <div>${esc(t.zone)}</div><div>${esc(t.status)}</div></div>`).join("");
  el("table-preview").textContent = !guests ? ""
    : assigned.length ? "Your table: " + assigned.map(t => t.name).join(" + ")
    : "Sorry, no table fits your group right now. Please call the hotline.";
}
async function submitOrder(event) {
  event.preventDefault();
  const value = id => el(id).value.trim();
  let ok = showError("err-co-name", checkName(value("co-name")));
  ok = showError("err-co-phone", checkPhone(value("co-phone"))) && ok;
  if (state.type === "delivery") {
    ok = showError("err-co-street", checkStreet(value("co-street"))) && ok;
    ok = showError("err-co-building", checkBuilding(value("co-building"))) && ok;
  }
  if (state.type === "dine_in") {
    ok = showError("err-co-guests", checkGuests(value("co-guests"))) && ok;
    ok = showError("err-co-date", checkDate(value("co-date"))) && ok;
    ok = showError("err-co-time", checkTime(value("co-time"))) && ok;
  }
  if (!cartCount()) { el("checkout-result").textContent = "Your cart is empty."; return; }
  if (!ok) return;
  const data = await api("order", {
    name: value("co-name"), phone: value("co-phone"), type: state.type,
    label: el("co-label").value, area: el("co-area").value,
    street: value("co-street"), building: value("co-building"),
    floor: value("co-floor"), apartment: value("co-apartment"),
    landmark: value("co-landmark"), notes: value("co-notes"),
    save_address: el("co-save").checked,
    guests: value("co-guests"), date: value("co-date"), time: value("co-time"),
    items: cartIds().map(id => ({ id: Number(id), quantity: state.cart[id] }))
  });
  if (!data.ok) { el("checkout-result").textContent = data.message; return; }
  state.cart = {}; renderCart();
  el("confirmation").className = "panel";
  el("confirmation").innerHTML = `<h3>Order confirmed</h3>
    <p>Your order number is <strong>#${data.order_id}</strong>.</p>
    ${data.table ? `<p>Your table is <strong>${esc(data.table)}</strong>.</p>` : ""}
    <p>Total: <strong>${egp(data.total)}</strong></p>
    <p>Use the order number and your mobile number on the Track Order page.</p>`;
  el("checkout-result").textContent = "";
  el("confirmation").scrollIntoView();
}

/* Reviews */
const starText = stars => "★★★★★".slice(0, stars) + "☆☆☆☆☆".slice(0, 5 - stars);
const reviewHtml = r => `<div class="review"><strong>${esc(r.customer_name)}</strong>
  ${starText(Number(r.stars))}<p>${esc(r.comment)}</p></div>`;
async function loadReviews() {
  const data = await api("reviews");
  el("reviews-average").textContent =
    `${data.average} / 5 (${data.reviews.length} reviews)`;
  el("reviews-list").innerHTML = data.reviews.map(reviewHtml).join("");
}
function renderStarPicker() {
  el("star-picker").innerHTML = [0, 1, 2, 3, 4, 5].map(i =>
    `<button type="button" class="star-btn${i && i <= state.stars ? " on" : ""}"
      data-stars="${i}">${i === 0 ? "0" : "★"}</button>`).join("");
  on(el("star-picker"), "[data-stars]", "click", btn => {
    state.stars = Number(btn.dataset.stars); renderStarPicker();
  });
}
async function submitReview(event) {
  event.preventDefault();
  let ok = showError("err-review-name", checkName(el("review-name").value.trim()));
  ok = showError("err-review-stars", checkStars(state.stars)) && ok;
  if (!ok) return;
  const data = await api("reviews", { name: el("review-name").value.trim(),
    stars: state.stars, comment: el("review-comment").value.trim() });
  el("review-result").textContent = data.message;
  if (data.ok) { el("review-comment").value = ""; loadReviews(); }
}

/* Tracking (refreshes itself until the order is served) */
async function submitTrack(event) {
  if (event) event.preventDefault();
  const id = el("track-id").value.trim(), phone = el("track-phone").value.trim();
  let ok = showError("err-track-id", checkOrderId(id));
  ok = showError("err-track-phone", checkPhone(phone)) && ok;
  if (!ok) return;
  const data = await api(`track&id=${encodeURIComponent(id)}&phone=${encodeURIComponent(phone)}`);
  if (!data.ok) {
    el("track-result").textContent = data.message;
    el("track-status").className = "panel hidden"; return;
  }
  el("track-result").textContent = "";
  const order = data.order;
  const current = data.stages.findIndex(s => s.key === order.status);
  el("track-status").className = "panel";
  el("track-status").innerHTML = `<h3>Order #${order.id}</h3>
    <div class="stages">${data.stages.map((stage, i) =>
      `<span class="stage ${i < current ? "done" : i === current ? "current" : ""}">
        ${esc(stage.label)}</span>`).join("")}</div>
    <p>Total: <strong>${egp(order.total)}</strong></p>
    ${order.table_name ? `<p>Table: <strong>${esc(order.table_name)}</strong></p>` : ""}`;
  clearTimeout(state.trackTimer);
  if (order.status !== "served") state.trackTimer = setTimeout(submitTrack, 8000);
}

/* Staff panel: stats, kitchen, menu manager, reservations, tables */
async function submitLogin(event) {
  event.preventDefault();
  const data = await api("login", { username: el("login-user").value.trim(),
    password: el("login-pass").value });
  if (data.ok) openPage("staff");
  else el("login-result").textContent = data.message;
}
const orderCard = (order, withButton) => `<div class="order-card">
  <strong>#${order.id}</strong> ${esc(order.customer_name)} (${esc(order.order_type)})
  ${order.table_name ? "- Table " + esc(order.table_name) : ""}
  <p>${order.items.map(i => i.quantity + " x " + esc(i.name)).join(", ")}</p>
  <p>Stage: <strong>${esc(order.stage_label)}</strong> - Total ${egp(order.total)}</p>
  ${withButton && order.status !== "served"
    ? `<button type="button" class="btn primary small"
        data-advance="${order.id}">Next Stage</button>` : ""}</div>`;
async function loadStaff() {
  const data = await api("dashboard");
  if (!data.ok) { openPage("staff-login"); return; }
  const s = data.stats;
  el("stat-cards").innerHTML = [
    [s.orders_today, "Orders today"], [egp(s.revenue_today), "Revenue today"],
    [s.pending, "Pending orders"], [s.average_rating + " / 5", "Average rating"]
  ].map(([value, label]) => `<div class="stat-card">
    <span class="stat-value">${value}</span>
    <span class="stat-label">${label}</span></div>`).join("");
  el("kitchen-list").innerHTML = data.orders.length
    ? data.orders.map(o => orderCard(o, true)).join("") : "<p>No orders yet.</p>";
  on(el("kitchen-list"), "[data-advance]", "click", async btn => {
    await api("advance", { order_id: Number(btn.dataset.advance) }); loadStaff();
  });
  el("reservations-list").innerHTML = data.reservations.length
    ? data.reservations.map(o => `<div class="order-card"><strong>#${o.id}</strong>
        ${esc(o.customer_name)} - ${o.guests} guests, ${esc(o.reservation_date)}
        ${esc(o.reservation_time)} - Table <strong>${esc(o.table_name || "-")}</strong>
        <p>Stage: <strong>${esc(o.stage_label)}</strong> - Total ${egp(o.total)}</p></div>`).join("")
    : "<p>No reservations yet.</p>";
  el("tables-list").innerHTML = data.tables.map(t =>
    `<div class="staff-row"><span class="grow">${esc(t.name)} - ${t.seats} seats
      (${esc(t.zone)})</span><span class="badge">${esc(t.status)}</span>
      ${["available", "reserved", "occupied"].map(status =>
        `<button type="button" class="btn small" data-table="${t.id}"
          data-status="${status}">${status}</button>`).join("")}</div>`).join("");
  on(el("tables-list"), "[data-table]", "click", async btn => {
    await api("table_status", { id: Number(btn.dataset.table),
      status: btn.dataset.status });
    loadStaff(); loadTables();
  });
  el("staff-reviews-list").innerHTML = data.reviews.map(r =>
    `<div class="staff-row"><span class="grow">${esc(r.customer_name)}
      ${starText(Number(r.stars))}</span><span>${esc(r.comment)}</span>
      <button type="button" class="btn small" data-del-review="${r.id}">Delete</button>
    </div>`).join("");
  on(el("staff-reviews-list"), "[data-del-review]", "click", async btn => {
    await api("delete_review", { id: Number(btn.dataset.delReview) }); loadStaff();
  });
  renderStaffMenu();
}
function renderStaffMenu() {
  el("staff-menu-list").innerHTML = state.items.map(item =>
    `<div class="staff-row"><span class="grow">${esc(item.name)}
      ${Number(item.is_special) ? '<span class="badge">Special</span>' : ""}</span>
      <label>Price <input type="text" id="price-${item.id}"
        value="${Number(item.price)}" /></label>
      <label><input type="checkbox" id="avail-${item.id}"
        ${Number(item.available) ? 'checked="checked"' : ""} /> Available</label>
      <button type="button" class="btn small" data-save="${item.id}">Save</button>
      <button type="button" class="btn small" data-special="${item.id}">Make Special</button>
      <button type="button" class="btn small" data-edit="${item.id}">Edit</button>
      <button type="button" class="btn small" data-delete="${item.id}">Delete</button>
    </div>`).join("");
  const save = async (id, special) => {
    const data = await api("dish", { id, price: Number(el("price-" + id).value),
      available: el("avail-" + id).checked, make_special: special });
    toast(data.message);
    if (data.ok) { await loadMenu(); loadSpecial(); renderStaffMenu(); }
  };
  on(el("staff-menu-list"), "[data-save]", "click", b => save(Number(b.dataset.save), false));
  on(el("staff-menu-list"), "[data-special]", "click", b => save(Number(b.dataset.special), true));
  on(el("staff-menu-list"), "[data-edit]", "click", b => editDish(findItem(b.dataset.edit)));
  on(el("staff-menu-list"), "[data-delete]", "click", async b => {
    if (!confirm("Delete this dish from the menu?")) return;
    const data = await api("dish_delete", { id: Number(b.dataset.delete) });
    toast(data.message);
    if (data.ok) { await loadMenu(); loadSpecial(); renderStaffMenu(); }
  });
}
function editDish(item) {
  el("dish-form-title").textContent = "Edit Menu Item";
  el("dish-submit").textContent = "Save Dish";
  el("dish-cancel").className = "btn";
  el("dish-id").value = item.id;
  ["name", "category", "price", "description", "story", "ingredients", "image"]
    .forEach(key => el("dish-" + key).value = item[key]);
  el("dish-spicy").checked = !!Number(item.is_spicy);
  el("dish-popular").checked = !!Number(item.is_popular);
  el("dish-form").scrollIntoView();
}
function resetDishForm() {
  el("dish-form").reset(); el("dish-id").value = "";
  el("dish-form-title").textContent = "Add New Menu Item";
  el("dish-submit").textContent = "Add Dish";
  el("dish-cancel").className = "btn hidden";
}
async function submitDish(event) {
  event.preventDefault();
  const value = id => el(id).value.trim();
  const data = await api("dish", {
    id: Number(el("dish-id").value) || 0, name: value("dish-name"),
    category: el("dish-category").value, price: Number(value("dish-price")),
    description: value("dish-description"), story: value("dish-story"),
    ingredients: value("dish-ingredients"), image: value("dish-image"),
    is_spicy: el("dish-spicy").checked, is_popular: el("dish-popular").checked
  });
  el("dish-result").textContent = data.message;
  if (data.ok) { resetDishForm(); await loadMenu(); renderStaffMenu(); }
}
function showStaffTab(tab) {
  ["kitchen", "menu", "reservations", "tables", "reviews"].forEach(name =>
    el("staff-" + name).className = name === tab ? "" : "hidden");
  document.querySelectorAll(".staff-tab").forEach(btn =>
    btn.classList.toggle("active", btn.dataset.tab === tab));
}

/* Start: phone keyboards/pickers are added at runtime so the static
   markup stays valid XHTML 1.0 Strict. */
function init() {
  [["co-phone", "tel"], ["track-phone", "tel"], ["menu-search", "search"],
   ["co-date", "date"], ["co-time", "time"], ["co-guests", "number"]]
    .forEach(([id, type]) => el(id).type = type);
  setTheme(document.documentElement.dataset.theme || "light");
  on(document, "[data-page]", "click", btn => openPage(btn.dataset.page));
  el("brand").addEventListener("click", () => openPage("welcome"));
  el("theme-btn").addEventListener("click", () =>
    setTheme(document.documentElement.dataset.theme === "dark" ? "light" : "dark"));
  [el("nav-cart"), el("floating-cart"), el("menu-cart-btn")]
    .forEach(btn => btn.addEventListener("click", openCart));
  el("cart-close").addEventListener("click", closeCart);
  el("cart-overlay").addEventListener("click", closeCart);
  el("cart-checkout").addEventListener("click", () => { closeCart(); openPage("checkout"); });
  el("menu-search").addEventListener("input", () => {
    state.search = el("menu-search").value; renderMenu();
  });
  on(el("type-choices"), ".choice-card", "click", card => {
    state.type = card.dataset.type; renderCheckout();
  });
  el("co-area").addEventListener("change", renderCheckout);
  el("co-phone").addEventListener("blur", loadSavedAddresses);
  el("co-guests").addEventListener("input", previewTable);
  el("checkout-form").addEventListener("submit", submitOrder);
  el("review-form").addEventListener("submit", submitReview);
  el("track-form").addEventListener("submit", submitTrack);
  el("login-form").addEventListener("submit", submitLogin);
  el("dish-form").addEventListener("submit", submitDish);
  el("dish-cancel").addEventListener("click", resetDishForm);
  el("logout-btn").addEventListener("click", async () => {
    await api("logout", {}); openPage("welcome");
  });
  on(document, ".staff-tab", "click", btn => showStaffTab(btn.dataset.tab));
  window.addEventListener("hashchange", () =>
    openPage((location.hash || "#welcome").slice(1)));
  renderStarPicker(); loadMenu(); loadSpecial(); renderCart();
  openPage((location.hash || "#welcome").slice(1));
}
document.addEventListener("DOMContentLoaded", init);
