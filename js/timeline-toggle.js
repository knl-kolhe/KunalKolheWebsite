function toggleTimeline() {
  const timeline = document.getElementById("extra-timeline");
  const button = document.getElementById("timeline-toggle");

  if (!timeline || !button) {
    console.warn("Timeline or button not found.");
    return;
  }

  const isHidden = timeline.style.display === "none" || timeline.style.display === "";

  timeline.style.display = isHidden ? "block" : "none";
  button.textContent = isHidden ? "Click to collapse timeline" : "Click to expand timeline";
  button.setAttribute("aria-expanded", String(isHidden));
}

document.addEventListener("DOMContentLoaded", function () {
  const button = document.getElementById("timeline-toggle");
  if (button) {
    button.addEventListener("click", toggleTimeline);
  }
});
