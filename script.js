document.addEventListener("DOMContentLoaded", function () {
  const showLoader = () => {
    const loader = document.getElementById("loader");
    if (loader) loader.style.display = "flex";
  };

  const hideLoader = () => {
    const loader = document.getElementById("loader");
    if (loader) loader.style.display = "none";
  };

  // Mobile Menu Toggle
  const menuToggle = document.getElementById("menu-toggle");
  const closeMenu = document.getElementById("close-menu");
  const mobileMenu = document.getElementById("mobile-menu");

  menuToggle?.addEventListener("click", () =>
    mobileMenu?.classList.add("open")
  );
  closeMenu?.addEventListener("click", () =>
    mobileMenu?.classList.remove("open")
  );
  mobileMenu
    ?.querySelectorAll("a")
    .forEach((link) =>
      link.addEventListener("click", () => mobileMenu.classList.remove("open"))
    );

  // Animate on Scroll
  const animateOnScroll = () => {
    document.querySelectorAll(".animate-on-scroll").forEach((el) => {
      const top = el.getBoundingClientRect().top;
      if (top < window.innerHeight - 100) el.classList.add("visible");
    });
  };
  window.addEventListener("scroll", animateOnScroll);
  animateOnScroll();

  // Counter Animation
  const counters = document.querySelectorAll(".counter");
  let counterStarted = false;
  const animateCounters = () => {
    counters.forEach((counter) => {
      const update = () => {
        const target = +counter.getAttribute("data-target");
        const current = +counter.innerText;
        const increment = Math.ceil(target / 200);
        if (current < target) {
          counter.innerText = current + increment;
          setTimeout(update, 20);
        } else {
          counter.innerText = target;
        }
      };
      update();
    });
  };
  window.addEventListener("scroll", () => {
    if (
      !counterStarted &&
      document.querySelector(".counter")?.getBoundingClientRect().top <
        window.innerHeight
    ) {
      animateCounters();
      counterStarted = true;
    }
  });

  // Load Jobs
  showLoader();
  fetch("jobs.json")
    .then((res) => {
      if (!res.ok) throw new Error("Failed to load jobs.json");
      return res.json();
    })
    .then((data) => {
      document.querySelectorAll(".job-section").forEach((section) => {
        const sectionId = section.getAttribute("data-department");
        const container = section.querySelector(".job-list");
        const filteredJobs = data.filter((job) => job.department === sectionId);

        let jobsToShow = [];
        if (filteredJobs.length >= 3) {
          jobsToShow = filteredJobs.slice(0, 3);
        } else if (filteredJobs.length > 0) {
          while (jobsToShow.length < 3) {
            jobsToShow.push(
              filteredJobs[jobsToShow.length % filteredJobs.length]
            );
          }
        } else {
          jobsToShow = Array(3).fill({
            title: "Coming Soon",
            location: "N/A",
            type: "TBD",
            role: "placeholder",
          });
        }

        container.innerHTML = jobsToShow
          .map(
            (job) => `
          <div class="job-card p-4 bg-white rounded-xl shadow-md" data-role="${job.role}">
            <h4 class="text-lg font-semibold mb-1 job-title">${job.title}</h4>
            <p class="text-sm text-gray-600">${job.location}</p>
            <p class="text-xs text-gray-500">${job.type}</p>
            <a href="#apply" class="apply-now-btn inline-block mt-3 bg-red-600 text-white px-4 py-2 rounded">Apply Now</a>
            <a href="#" class="refer-btn block text-sm text-red-600 mt-2" data-job="${job.title}">Refer a Friend</a>
          </div>
        `
          )
          .join("");
      });

      bindApplyAndReferButtons();
    })
    .catch((error) => console.error("Error loading jobs:", error))
    .finally(() => hideLoader());

  // Department Toggle
  document.querySelectorAll(".department-toggle").forEach((toggle) => {
    toggle.addEventListener("click", () => {
      const targetId = toggle.getAttribute("data-target");
      const target = document.getElementById(targetId);
      if (target.classList.contains("hidden")) {
        target.classList.remove("hidden", "fade-out");
        target.classList.add("fade-in");
        toggle.innerHTML = `Hide details <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>`;
      } else {
        target.classList.add("hidden");
        toggle.innerHTML = `Learn more <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>`;
      }
    });
  });

  // Filter Jobs
  document.querySelectorAll(".filter-btn").forEach((button) => {
    button.addEventListener("click", () => {
      document
        .querySelectorAll(".filter-btn")
        .forEach((btn) => btn.classList.remove("active"));
      button.classList.add("active");

      const filter = button.getAttribute("data-filter");
      document.querySelectorAll(".job-card").forEach((card) => {
        const role = card.getAttribute("data-role");
        card.style.display =
          filter === "all" || role === filter ? "block" : "none";
      });
    });
  });

  // Contact Form Validation (This remains as it's separate from the application form)
  const contactForm = document.getElementById("contact-form");
  if (contactForm) {
    contactForm.addEventListener("submit", (e) => {
      e.preventDefault();
      let valid = true;

      const fields = [
        { id: "name", error: "name-error" },
        {
          id: "contact-email",
          error: "email-error",
          pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        },
        { id: "subject", error: "subject-error" },
        { id: "message", error: "message-error" },
      ];

      fields.forEach(({ id, error, pattern }) => {
        const input = document.getElementById(id);
        const errorBox = document.getElementById(error);
        const value = input.value.trim();
        const isValid = pattern ? pattern.test(value) : value !== "";
        errorBox.classList.toggle("hidden", isValid);
        valid = valid && isValid;
      });

      if (valid) {
        const success = document.getElementById("form-success");
        success.classList.remove("hidden", "fade-out");
        success.classList.add("fade-in");
        contactForm.reset();
        setTimeout(() => success.classList.add("hidden"), 4000);
      }
    });
  }

  // Apply & Refer Button Binding
  function bindApplyAndReferButtons() {
    const applyFormSection = document.getElementById("apply-now-section");

    document.querySelectorAll(".apply-now-btn").forEach((btn) => {
      btn.addEventListener("click", function () {
        const jobTitle =
          this.closest(".job-card").querySelector(".job-title").innerText;
        // This line assumes an element with ID 'position' exists on the page
        // If application.html is loaded directly, this might not apply.
        // The application.html form handles its own 'position' field.
        const positionInput = document.querySelector("#position");
        if (positionInput) {
          positionInput.value = jobTitle;
        }

        // Ensure applyFormSection exists before trying to manipulate it
        if (applyFormSection) {
          applyFormSection.classList.remove("hidden");
          applyFormSection.scrollIntoView({ behavior: "smooth" });
        }
      });
    });

    document.querySelectorAll(".refer-btn").forEach((btn) => {
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        const jobTitle = btn.getAttribute("data-job") || "this job";
        const jobLink = window.location.href + "#jobs";
        const message = `Hey! I found a job opportunity for *${jobTitle}* at SWEWS (hiring for Jio).\\nApply here: ${jobLink}`;
        const encoded = encodeURIComponent(message);
        window.open(`https://wa.me/?text=${encoded}`, "_blank");
      });
    });
  }

  bindApplyAndReferButtons();
});
