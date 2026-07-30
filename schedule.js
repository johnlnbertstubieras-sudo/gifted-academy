const data = JSON.parse(localStorage.getItem("spedScreening")) || {};
document.getElementById("resultText").textContent =
  `Child: ${data.childName || "N/A"} | Score: ${data.score || 0} | Level: ${data.level || "Moderate"}. Please schedule an evaluation appointment.`;

document.getElementById("bookBtn").addEventListener("click", function () {
  const date = document.getElementById("appointmentDate").value;
  const time = document.getElementById("appointmentTime").value;
  const parentName = document.getElementById("parentName").value;
  const contactNumber = document.getElementById("contactNumber").value;

  if (!date || !time || !parentName || !contactNumber) {
    alert("Please complete all fields.");
    return;
  }

  const appointment = {
    childName: data.childName || "",
    level: data.level || "Moderate",
    date,
    time,
    parentName,
    contactNumber,
    appointmentId: "EV-" + Math.floor(Math.random() * 1000000)
  };

  localStorage.setItem("spedAppointment", JSON.stringify(appointment));

  const box = document.getElementById("confirmationBox");
  box.style.display = "block";
  box.innerHTML = `
    <h2>Appointment Confirmed</h2>
    <p><strong>Appointment ID:</strong> ${appointment.appointmentId}</p>
    <p><strong>Child:</strong> ${appointment.childName}</p>
    <p><strong>Date:</strong> ${appointment.date}</p>
    <p><strong>Time:</strong> ${appointment.time}</p>
    <p><strong>Level:</strong> ${appointment.level}</p>
  `;
});