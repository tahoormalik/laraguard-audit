(function () {
  // Optional founder contact configuration (leave empty until ready; zero dead placeholders shown)
  const CONTACT_CONFIG = Object.assign(
    { email: "", bookingUrl: "" },
    window.LARAGUARD_CONTACT || {}
  );

  const PHP_EOL = {
    "7.4": { status: "EXPIRED", eol: "2022-11-28", risk: 32 },
    "8.0": { status: "EXPIRED", eol: "2023-11-26", risk: 32 },
    "8.1": { status: "EXPIRED", eol: "2025-12-31", risk: 30 },
    "8.2": { status: "IMMINENT", eol: "2026-12-31", risk: 22 },
    "8.3": { status: "SECURITY_ONLY", eol: "2027-12-31", risk: 0 },
    "8.4": { status: "ACTIVE", eol: "2028-12-31", risk: 0 },
    "8.5": { status: "ACTIVE", eol: "2029-12-31", risk: 0 },
  };

  const LARAVEL_EOL = {
    "8": { status: "EXPIRED", eol: "2023-01-24", risk: 35, hops: 5 },
    "9": { status: "EXPIRED", eol: "2024-02-06", risk: 35, hops: 4 },
    "10": { status: "EXPIRED", eol: "2025-02-04", risk: 32, hops: 3 },
    "11": { status: "EXPIRED", eol: "2026-03-12", risk: 28, hops: 2 },
    "12": { status: "IMMINENT", eol: "2027-02-24", risk: 20, hops: 1 },
    "13": { status: "ACTIVE", eol: "2028-03-17", risk: 0, hops: 0 },
  };

  const LEGACY_PACKAGES = {
    "fideloper/proxy": "Merged into Laravel core",
    "fruitcake/laravel-cors": "Merged into Laravel core (v9.2+)",
    "laravelcollective/html": "Abandoned; migrate to Blade components or spatie/laravel-html",
    "swiftmailer/swiftmailer": "Abandoned; migrate to Symfony Mailer",
    "facade/ignition": "Legacy error page package",
    "tymon/jwt-auth": "Often lags major Laravel releases; verify compatibility",
  };

  let detectedPackages = [];

  function daysUntil(isoDate) {
    const now = new Date();
    const target = new Date(isoDate + "T23:59:59Z");
    return Math.ceil((target - now) / (1000 * 60 * 60 * 24));
  }

  function updateCountdowns() {
    const phpDays = daysUntil("2026-12-31");
    const l12Days = daysUntil("2027-02-24");
    const phpEl = document.getElementById("php82-countdown");
    const l12El = document.getElementById("l12-countdown");
    if (phpEl) phpEl.textContent = phpDays > 0 ? `Dec 31, 2026 (${phpDays}d)` : "Ended Dec 31, 2026";
    if (l12El) l12El.textContent = l12Days > 0 ? `Feb 24, 2027 (${l12Days}d)` : "Ended Feb 24, 2027";
  }

  function renderEstimate(phpVal, larVal, testsVal, buyerVal, extraNotes) {
    const php = PHP_EOL[phpVal] || PHP_EOL["8.2"];
    const lar = LARAVEL_EOL[larVal] || LARAVEL_EOL["11"];
    const testRisk = testsVal === "none" ? 14 : testsVal === "partial" ? 6 : 0;
    const pkgRisk = Math.min(20, detectedPackages.length * 6);
    const score = Math.min(100, php.risk + lar.risk + testRisk + pkgRisk);

    let grade = "Grade A";
    let color = "#22c55e";
    let headline = "Supported Stack — Ideal for Routine Care Plan";

    if (score >= 70) {
      grade = "Grade F";
      color = "#ef4444";
      headline = "Out of Security Support — Upgrade Recommended";
    } else if (score >= 50) {
      grade = "Grade D";
      color = "#f97316";
      headline = "High Maintenance & Upgrade Debt";
    } else if (score >= 30) {
      grade = "Grade C";
      color = "#f59e0b";
      headline = "Upcoming Lifecycle Deadline — Plan Upgrade";
    } else if (score >= 15) {
      grade = "Grade B";
      color = "#38bdf8";
      headline = "Low Risk — Routine Maintenance";
    }

    const bullets = [
      `PHP ${phpVal}: ${php.status} (official security patches end ${php.eol}).`,
      `Laravel ${larVal}: ${lar.status} (${lar.hops} major version hop${lar.hops === 1 ? "" : "s"} behind Laravel 13).`,
      testsVal === "none"
        ? "Minimal automated tests: baseline smoke tests should be added before upgrading."
        : "Existing automated tests shorten upgrade turnaround and lower regression risk.",
    ];

    if (detectedPackages.length > 0) {
      bullets.push(`Legacy packages detected: ${detectedPackages.join(", ")}.`);
    }
    if (extraNotes) {
      bullets.push(extraNotes);
    }

    const isAgency = buyerVal === "agency";
    let sprintText = "";
    if (lar.hops === 0 && php.risk === 0) {
      sprintText = isAgency
        ? "Already current — Agency Care Plan: $199/mo per app (2+ apps)"
        : "Already current — Essential Care Plan: $249/mo (£199/mo)";
    } else if (lar.hops <= 1) {
      sprintText = isAgency
        ? "$950 – $1,450 white-label fixed (3–5 business days)"
        : "$950 – $1,600 intro fixed (3–5 business days)";
    } else {
      sprintText = isAgency
        ? "$1,600 – $2,800 white-label fixed (7–12 business days)"
        : "$1,800 – $3,200 intro fixed (7–14 business days)";
    }

    const pill = document.getElementById("out-grade");
    pill.textContent = grade;
    pill.style.background = color;
    document.getElementById("out-score").textContent = `Risk Score: ${score}/100`;
    document.getElementById("out-headline").textContent = headline;
    document.getElementById("out-sprint").textContent = sprintText;

    const list = document.getElementById("out-bullets");
    list.innerHTML = "";
    bullets.forEach((b) => {
      const li = document.createElement("li");
      li.textContent = b;
      list.appendChild(li);
    });
  }

  function calculateFromForm() {
    renderEstimate(
      document.getElementById("php-version").value,
      document.getElementById("laravel-version").value,
      document.getElementById("test-coverage").value,
      document.getElementById("buyer-type").value,
      ""
    );
  }

  function analyzePastedComposer() {
    const raw = document.getElementById("composer-input").value.trim();
    const msg = document.getElementById("composer-parse-msg");
    if (!raw) {
      msg.textContent = "Paste a valid composer.json object first.";
      return;
    }
    try {
      const data = JSON.parse(raw);
      const req = Object.assign({}, data.require || {}, data["require-dev"] || {});
      const phpRaw = String((data.config && data.config.platform && data.config.platform.php) || req.php || "");
      const larRaw = String(req["laravel/framework"] || "");

      const phpMatch = phpRaw.match(/(\d+\.\d+)/);
      const larMatch = larRaw.match(/(\d+)/);
      const phpVal = phpMatch && PHP_EOL[phpMatch[1]] ? phpMatch[1] : "8.2";
      const larVal = larMatch && LARAVEL_EOL[larMatch[1]] ? larMatch[1] : "11";

      detectedPackages = Object.keys(LEGACY_PACKAGES).filter((pkg) => Object.prototype.hasOwnProperty.call(req, pkg));

      const phpSelect = document.getElementById("php-version");
      const larSelect = document.getElementById("laravel-version");
      if (phpSelect.querySelector(`option[value="${phpVal}"]`)) phpSelect.value = phpVal;
      if (larSelect.querySelector(`option[value="${larVal}"]`)) larSelect.value = larVal;

      const project = data.name ? `Analyzed ${data.name} locally in browser.` : "Analyzed composer.json locally in browser.";
      msg.textContent = `${project} Found PHP ${phpVal}, Laravel ${larVal}, ${detectedPackages.length} legacy package(s).`;
      renderEstimate(phpVal, larVal, document.getElementById("test-coverage").value, document.getElementById("buyer-type").value, project);
    } catch (err) {
      msg.textContent = "Could not parse JSON — check for syntax errors in composer.json.";
    }
  }

  function setupContactLinks(briefText) {
    const emailLink = document.getElementById("direct-email-link");
    const bookLink = document.getElementById("booking-link");
    if (CONTACT_CONFIG.email && emailLink) {
      emailLink.href = `mailto:${encodeURIComponent(CONTACT_CONFIG.email)}?subject=${encodeURIComponent("LaraGuard Free Health Audit Request")}&body=${encodeURIComponent(briefText || "")}`;
      emailLink.classList.remove("hidden");
    }
    if (CONTACT_CONFIG.bookingUrl && bookLink) {
      bookLink.href = CONTACT_CONFIG.bookingUrl;
      bookLink.classList.remove("hidden");
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    updateCountdowns();
    calculateFromForm();
    setupContactLinks("");

    const menuToggle = document.getElementById("menu-toggle");
    const nav = document.getElementById("main-nav");
    if (menuToggle && nav) {
      menuToggle.addEventListener("click", function () {
        const isOpen = nav.classList.toggle("open");
        menuToggle.setAttribute("aria-expanded", String(isOpen));
      });
      nav.querySelectorAll("a").forEach((a) => {
        a.addEventListener("click", () => nav.classList.remove("open"));
      });
    }

    document.querySelectorAll("[data-select-offer]").forEach((btn) => {
      btn.addEventListener("click", function () {
        const sel = document.getElementById("req-offer");
        if (sel) sel.value = btn.getAttribute("data-select-offer");
      });
    });

    const riskForm = document.getElementById("risk-form");
    if (riskForm) {
      riskForm.addEventListener("change", function () {
        detectedPackages = [];
        calculateFromForm();
      });
    }

    const scanBtn = document.getElementById("scan-composer-btn");
    if (scanBtn) scanBtn.addEventListener("click", analyzePastedComposer);

    const sampleBtn = document.getElementById("load-sample-btn");
    if (sampleBtn) {
      sampleBtn.addEventListener("click", function () {
        document.getElementById("composer-input").value = JSON.stringify(
          {
            name: "client/legacy-portal",
            require: {
              php: "^8.2",
              "laravel/framework": "^11.0",
              "laravelcollective/html": "^6.4",
              "fideloper/proxy": "^4.4",
            },
          },
          null,
          2
        );
        analyzePastedComposer();
      });
    }

    const copyCli = document.getElementById("copy-cli");
    if (copyCli) {
      copyCli.addEventListener("click", function () {
        navigator.clipboard.writeText(document.getElementById("cli-snippet").textContent).then(() => {
          copyCli.textContent = "Copied!";
          setTimeout(() => (copyCli.textContent = "Copy CLI"), 1500);
        });
      });
    }

    const reqForm = document.getElementById("audit-request-form");
    if (reqForm) {
      reqForm.addEventListener("submit", function (e) {
        e.preventDefault();
        const name = document.getElementById("req-name").value.trim();
        const company = document.getElementById("req-company").value.trim();
        const email = document.getElementById("req-email").value.trim();
        const offer = document.getElementById("req-offer").value;
        const notes = document.getElementById("req-notes").value.trim();
        const errEl = document.getElementById("form-error");

        if (!name || !company || !email || !email.includes("@") || !notes) {
          errEl.textContent = "Please complete all required fields with a valid email address.";
          return;
        }
        errEl.textContent = "";

        const brief = [
          "LARAGUARD AUDIT / SERVICE REQUEST",
          `Date: ${new Date().toISOString().slice(0, 10)}`,
          `Name: ${name}`,
          `Company / Agency: ${company}`,
          `Email: ${email}`,
          `Selected Offer: ${offer}`,
          `Estimated Risk Snapshot: ${document.getElementById("out-grade").textContent} (${document.getElementById("out-score").textContent})`,
          "",
          "Stack & Maintenance Context:",
          notes,
        ].join("\n");

        document.getElementById("brief-preview").textContent = brief;
        document.getElementById("brief-output-box").classList.remove("hidden");
        setupContactLinks(brief);
      });
    }

    const copyBrief = document.getElementById("copy-brief-btn");
    if (copyBrief) {
      copyBrief.addEventListener("click", function () {
        navigator.clipboard.writeText(document.getElementById("brief-preview").textContent).then(() => {
          copyBrief.textContent = "Copied!";
          setTimeout(() => (copyBrief.textContent = "Copy Brief"), 1500);
        });
      });
    }

    const dlBrief = document.getElementById("download-brief-btn");
    if (dlBrief) {
      dlBrief.addEventListener("click", function () {
        const text = document.getElementById("brief-preview").textContent;
        const blob = new Blob([text], { type: "text/plain;charset=utf-8" });
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = "laraguard-audit-request.txt";
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
      });
    }
  });
})();
