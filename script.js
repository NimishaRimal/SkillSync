// SkillSync - Main JavaScript

document.addEventListener("DOMContentLoaded", function () {

    // Navbar shadow on scroll
    const navbar = document.querySelector(".skillsync-navbar");

    window.addEventListener("scroll", function () {
        if (window.scrollY > 20) {
            navbar.style.boxShadow = "0 10px 30px rgba(0, 0, 0, 0.15)";
        } else {
            navbar.style.boxShadow = "none";
        }
    });


    // Smooth scrolling for internal links
    document.querySelectorAll('a[href^="#"]').forEach(function (link) {

        link.addEventListener("click", function (e) {

            const targetId = this.getAttribute("href");

            if (targetId === "#") return;

            const target = document.querySelector(targetId);

            if (target) {
                e.preventDefault();

                target.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }

        });

    });

});