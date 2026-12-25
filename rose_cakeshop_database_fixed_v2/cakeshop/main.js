const UPDATE = ({ x, y }) => {
  const xNorm = (x / window.innerWidth - 0.5) * 2;
  const yNorm = (y / window.innerHeight - 0.5) * 2;

  document.documentElement.style.setProperty("--x", xNorm);
  document.documentElement.style.setProperty("--y", yNorm);
};

window.addEventListener("mousemove", UPDATE);

const handleOrientation = ({ beta, gamma }) => {
  const isLandscape = window.matchMedia("(orientation: landscape)").matches;
  const xVal = Math.max(
    -1, Math.min(1, isLandscape ? (beta || 0) / 30 : (gamma || 0) / 30)
  );
  const yVal = Math.max(
    -1, Math.min(1, isLandscape ? Math.abs(gamma || 0) / 30 : (beta || 0) / 30)
  );

  document.documentElement.style.setProperty("--x", xVal);
  document.documentElement.style.setProperty("--y", yVal);
};

const START = () => {
  if (DeviceOrientationEvent?.requestPermission) {
    DeviceOrientationEvent.requestPermission().then(result => {
      if (result === "granted") {
        window.addEventListener("deviceorientation", handleOrientation);
      }
    });
  } else {
    window.addEventListener("deviceorientation", handleOrientation);
  }
};

document.body.addEventListener("click", START, { once: true });



function toggleDarkMode() {

    document.body.classList.toggle("dark-mode");

    if (document.body.classList.contains("dark-mode")) {
        localStorage.setItem("darkMode", "enabled");
    } else {
        localStorage.setItem("darkMode", "disabled");
    }

}

window.onload = function () {

    if (localStorage.getItem("darkMode") === "enabled") {
        document.body.classList.add("dark-mode");
    }

};