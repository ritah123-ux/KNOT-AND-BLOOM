const form = document.getElementById("orderForm");
const itemSel = document.getElementById("item");
const qty = document.getElementById("quantity");
const totalBox = document.getElementById("totalBox");
const notes = document.getElementById("notes");
const counter = document.getElementById("counter");
const neededBy = document.getElementById("needed_by");
const submitBtn = form.querySelector('button[type="submit"]');

// Earliest allowed date = today + 7 days
const min = new Date();
min.setDate(min.getDate() + 7);
neededBy.min = min.toISOString().split("T")[0];

/* ---------- Interactive feature 1: live price estimate ---------- */
function updateTotal() {
  const price = parseInt(
    itemSel.options[itemSel.selectedIndex].dataset.price || 0,
    10
  );
  const q = parseInt(qty.value, 10) || 0;
  let total = price * q;
  if (form.querySelector('input[value="Gift wrap"]').checked) total += 150;
  if (form.querySelector('input[value="Personalised tag"]').checked)
    total += 200;
  totalBox.textContent =
    "Estimated total: KES " + total.toLocaleString("en-KE");
}
itemSel.addEventListener("change", updateTotal);
qty.addEventListener("input", updateTotal);
form
  .querySelectorAll('input[name="extras[]"]')
  .forEach((c) => c.addEventListener("change", updateTotal));

/* ---------- Interactive feature 2: live character counter ---------- */
notes.addEventListener("input", () => {
  counter.textContent = notes.value.length + " / 250";
});

/* ---------- Interactive feature 3: chosen colour message ---------- */
const colourNote = document.createElement("p");
colourNote.className = "colour-note";
document.querySelector(".swatches").after(colourNote);

const colourError = form
  .querySelector('input[name="color"]')
  .closest(".field")
  .querySelector(".error");
form.querySelectorAll('input[name="color"]').forEach((r) => {
  r.addEventListener("change", () => {
    colourNote.textContent = "âœ¨ You chose " + r.value;
    colourError.textContent = "";
  });
});

/* ---------- Validation rules (return '' when valid) ---------- */
const rules = {
  full_name: (v) =>
    /^[A-Za-z' .-]{3,100}$/.test(v.trim())
      ? ""
      : "Enter your full name (letters only, min 3 characters).",
  phone: (v) =>
    /^(\+254|0)[17]\d{8}$/.test(v.trim())
      ? ""
      : "Enter a valid Kenyan number, e.g. 0712345678.",
  email: (v) =>
    /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim())
      ? ""
      : "Enter a valid email address.",
  county: (v) => (v === "" ? "Please select a delivery county." : ""),
  item: (v) => (v === "" ? "Please choose an item." : ""),
  quantity: (v) => {
    const n = parseInt(v, 10);
    return n >= 1 && n <= 20 ? "" : "Quantity must be between 1 and 20.";
  },
  needed_by: (v) =>
    v === "" || v < neededBy.min
      ? "Pick a date at least 7 days from today."
      : "",
};

function showError(el, msg) {
  el.closest(".field").querySelector(".error").textContent = msg;
  el.classList.toggle("invalid", msg !== "");
}

function validateField(name) {
  const el = form.elements[name];
  const msg = rules[name](el.value);
  showError(el, msg);
  return msg === "";
}

// Live validation: check when leaving a field, and re-check while fixing it
Object.keys(rules).forEach((name) => {
  const el = form.elements[name];
  el.addEventListener("blur", () => validateField(name));
  el.addEventListener("input", () => {
    if (el.classList.contains("invalid")) validateField(name);
  });
  el.addEventListener("change", () => {
    if (el.classList.contains("invalid")) validateField(name);
  });
});

/* ---------- Validate everything on submit ---------- */
form.addEventListener("submit", (e) => {
  let ok = true;
  Object.keys(rules).forEach((name) => {
    if (!validateField(name)) ok = false;
  });

  if (!form.querySelector('input[name="color"]:checked')) {
    colourError.textContent = "Please pick a colour.";
    ok = false;
  }

  if (!ok) {
    e.preventDefault();
    const first = form.querySelector(".invalid");
    if (first) first.focus();
    else colourError.scrollIntoView({ behavior: "smooth", block: "center" });
    return;
  }

  // Prevent double submissions
  submitBtn.disabled = true;
  submitBtn.textContent = "Sending your orderâ€¦ ðŸ§¶";
});

// Re-enable the button if the user comes back with the browser's Back button
window.addEventListener("pageshow", () => {
  submitBtn.disabled = false;
  submitBtn.textContent = "Place order ðŸŒ¸";
});