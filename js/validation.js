/* Client-side validation. Same regex rules and messages as the
   server (includes/functions.php). Each check returns
   {valid: true/false, message: "..."} */
const RULES = {
  name: [/^[A-Za-z][A-Za-z .'-]{1,59}$/, "Please enter your name using letters only."],
  phone: [/^(?:\+20|0)?1[0125][0-9]{8}$/, "Please enter a valid Egyptian mobile number, e.g. 01012345678."],
  street: [/^.{3,120}$/, "Please enter your street."],
  building: [/^.{1,40}$/, "Please enter your building."],
  guests: [/^[1-9][0-9]?$/, "Guests must be a number from 1 to 12."],
  date: [/^\d{4}-\d{2}-\d{2}$/, "Please choose today or a later date."],
  time: [/^([01]\d|2[0-3]):[0-5]\d$/, "Please choose a valid time."],
  stars: [/^[0-5]$/, "Please choose from 0 to 5 stars."],
  orderId: [/^[1-9][0-9]*$/, "Please enter your order number."]
};
function check(rule, value) {
  const [regex, message] = RULES[rule];
  let valid = regex.test(String(value).trim());
  if (rule === "guests") valid = valid && Number(value) <= 12;
  if (rule === "date") valid = valid && value >= new Date().toISOString().slice(0, 10);
  return { valid, message: valid ? "" : message };
}
const checkName = v => check("name", v), checkPhone = v => check("phone", v);
const checkStreet = v => check("street", v), checkBuilding = v => check("building", v);
const checkGuests = v => check("guests", v), checkDate = v => check("date", v);
const checkTime = v => check("time", v), checkStars = v => check("stars", v);
const checkOrderId = v => check("orderId", v);
/* Show or clear the error under a field. Returns true when valid. */
function showError(id, result) {
  const box = document.getElementById(id);
  if (box) box.textContent = result.valid ? "" : result.message;
  return result.valid;
}
