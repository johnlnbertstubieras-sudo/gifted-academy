const form = document.getElementById("screeningForm");
const meterFill = document.getElementById("meterFill");
const scoreValue = document.getElementById("scoreValue");
const severityLevel = document.getElementById("severityLevel");

const fields = ["q1", "q2", "q3", "q4", "q5", "q6", "q7"];

function calculateScore() {
  let score = 0;

  for (const field of fields) {
    const value = form.elements[field].value;
    if (value === "") return null;
    score += parseInt(value, 10);
  }

  return score;
}

function getLevel(score) {
  if (score <= 7) return "Mild";
  if (score <= 14) return "Moderate";
  return "Severe";
}

function updateMeter() {
  const score = calculateScore();

  if (score === null) return;

  const percent = Math.round((score / 21) * 100);
  const level = getLevel(score);

  meterFill.style.width = percent + "%";
  scoreValue.textContent = score;
  severityLevel.textContent = level;
}

form.addEventListener("change", updateMeter);

