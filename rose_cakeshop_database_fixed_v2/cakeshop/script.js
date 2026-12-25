
document.addEventListener("DOMContentLoaded", () => {

    const elements = document.querySelectorAll(".slide-left, .slide-right");

    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add("show");
            }
        });
    }, {
        threshold: 0.2
    });

    elements.forEach(el => {
        observer.observe(el);
    });

});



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