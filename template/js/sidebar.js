
  // Toggle sidebar
  document.getElementById("toggleBtn").addEventListener("click", () => {
    document.getElementById("sidebar").classList.toggle("open");
  });

  // Toggle dropdowns
  document.querySelectorAll(".dropdown").forEach(item => {
    item.addEventListener("click", () => {
      item.classList.toggle("open");
    });
  });

