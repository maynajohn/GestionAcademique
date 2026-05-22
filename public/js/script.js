const savedTheme = (() => {
  try {
    return localStorage.getItem("novasphere-theme");
  } catch {
    return null;
  }
})();

if (savedTheme === "dark" || savedTheme === "light") {
  document.documentElement.setAttribute("data-theme", savedTheme);
}

document.addEventListener("DOMContentLoaded", () => {
  // On detecte la page courante pour ajuster les liens de compte et l'etat actif du menu.
  const currentFile = window.location.pathname.split("/").pop();
  const roleConfig = currentFile?.startsWith("dashboard-admin")
    ? { accountHref: "dashboard-admin-informations.php", accountLabel: "Mon compte", icon: "fa-user-shield", roleLabel: "Admin" }
    : currentFile?.startsWith("dashboard-enseignant")
      ? { accountHref: "dashboard-enseignant-informations.php", accountLabel: "Mon compte", icon: "fa-user-tie", roleLabel: "Enseignant" }
      : currentFile?.startsWith("dashboard-etudiant")
        ? { accountHref: "dashboard-etudiant-informations.php", accountLabel: "Mon compte", icon: "fa-user-graduate", roleLabel: "Etudiant" }
        : null;

  document.querySelectorAll(".nav-actions").forEach((actions) => {
    const logoutLink = actions.querySelector('a[href*="login.php"], a[href*="logout.php"]');
    const rolePill = actions.querySelector(".pill");
    if (logoutLink && !logoutLink.querySelector("i")) {
      logoutLink.innerHTML = `<i class="fa-solid fa-right-from-bracket"></i> ${logoutLink.textContent.trim()}`;
      logoutLink.classList.add("nav-ghost");
    }

    if (roleConfig && rolePill) {
      const accountButton = document.createElement("button");
      accountButton.type = "button";
      accountButton.className = "btn btn-ghost account-trigger";
      accountButton.setAttribute("data-modal-action", "account-menu");
      accountButton.setAttribute("data-account-href", roleConfig.accountHref);
      accountButton.setAttribute("data-account-label", roleConfig.accountLabel);
      accountButton.setAttribute("data-account-role", roleConfig.roleLabel);
      accountButton.setAttribute("data-account-icon", roleConfig.icon);
      accountButton.setAttribute("aria-label", roleConfig.accountLabel);
      accountButton.setAttribute("title", roleConfig.accountLabel);
      if (logoutLink?.href) {
        accountButton.setAttribute("data-logout-href", logoutLink.href);
      }
      accountButton.innerHTML = `
        <span class="account-trigger__icon"><i class="fa-solid ${roleConfig.icon}"></i></span>
        <span class="account-trigger__label">${roleConfig.roleLabel}</span>
      `;
      rolePill.replaceWith(accountButton);
      actions.appendChild(accountButton);
    }

    if (roleConfig && logoutLink) {
      logoutLink.remove();
    }
  });

  document.querySelectorAll(".nav-list .nav-item[href]").forEach((link) => {
    const hrefFile = link.getAttribute("href")?.split("/").pop();
    const isCurrent = Boolean(currentFile && hrefFile && hrefFile === currentFile);
    link.classList.toggle("is-current", isCurrent);
    if (isCurrent) {
      link.setAttribute("aria-current", "page");
    } else {
      link.removeAttribute("aria-current");
    }
  });

  const modal = document.createElement("div");
  modal.className = "app-modal";
  modal.innerHTML = `
    <div class="app-modal__dialog" role="dialog" aria-modal="true" aria-label="Boite de dialogue">
      <div id="modal-content"></div>
    </div>
  `;
  document.body.appendChild(modal);

  const dialog = modal.querySelector(".app-modal__dialog");
  const modalContent = modal.querySelector("#modal-content");
  let activeDeleteTarget = null;

  const closeModal = () => {
    modal.classList.remove("is-visible");
    dialog.classList.remove("app-modal__dialog--wide");
    dialog.classList.remove("app-modal__dialog--dropdown");
    modal.classList.remove("app-modal--dropdown");
    modalContent.innerHTML = "";
    activeDeleteTarget = null;
  };

  const openModal = (content, options = {}) => {
    dialog.classList.toggle("app-modal__dialog--wide", Boolean(options.wide));
    dialog.classList.toggle("app-modal__dialog--dropdown", Boolean(options.dropdown));
    modal.classList.toggle("app-modal--dropdown", Boolean(options.dropdown));
    modalContent.innerHTML = content;
    modal.classList.add("is-visible");

    modalContent.querySelectorAll("[data-close-modal]").forEach((button) => {
      button.addEventListener("click", closeModal);
    });

    if (options.onOpen) options.onOpen();
  };

  const escapeHtml = (value) =>
    String(value ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");

  const buildPairsTable = (pairs) => `
    <table class="modal-table">
      <tbody>
        ${pairs
      .map(
        (pair) => `
              <tr>
                <th>${escapeHtml(pair.label)}</th>
                <td>${pair.value}</td>
              </tr>
            `
      )
      .join("")}
      </tbody>
    </table>
  `;

  const parseJson = (value, fallback) => {
    try {
      return JSON.parse(value);
    } catch {
      return fallback;
    }
  };

  const applyTheme = (theme) => {
    const safeTheme = theme === "dark" ? "dark" : "light";
    document.documentElement.setAttribute("data-theme", safeTheme);
    try {
      localStorage.setItem("novasphere-theme", safeTheme);
    } catch {
      // Rien a faire si le stockage n'est pas disponible.
    }

    document.querySelectorAll("[data-theme-toggle]").forEach((button) => {
      const isDark = safeTheme === "dark";
      button.setAttribute("aria-pressed", String(isDark));
      button.setAttribute("title", isDark ? "Activer le theme clair" : "Activer le theme sombre");
      button.innerHTML = `
        <span class="theme-toggle__icon">
          <i class="fa-solid ${isDark ? "fa-sun" : "fa-moon"}"></i>
        </span>
      `;
    });
  };

  const activeTheme = document.documentElement.getAttribute("data-theme") === "dark" ? "dark" : "light";

  const bodyNotifications = parseJson(document.body?.dataset.notifications || "[]", []);
  const bodyNotificationTitle = document.body?.dataset.notificationsTitle || "Notifications";
  const roleName = currentFile?.startsWith("dashboard-admin")
    ? "admin"
    : currentFile?.startsWith("dashboard-enseignant")
      ? "teacher"
      : currentFile?.startsWith("dashboard-etudiant")
        ? "student"
        : "";
  const notificationCacheKey = roleName ? `novasphere-notifications-cache-${roleName}` : "";
  const notificationStorageKey = roleName ? `novasphere-notifications-seen-${roleName}` : "";
  const readNotificationCache = () => {
    if (!notificationCacheKey) return null;
    try {
      return parseJson(localStorage.getItem(notificationCacheKey) || "null", null);
    } catch {
      return null;
    }
  };
  const writeNotificationCache = (payload) => {
    if (!notificationCacheKey) return;
    try {
      localStorage.setItem(notificationCacheKey, JSON.stringify(payload));
    } catch {
      // Rien a faire si le stockage n'est pas disponible.
    }
  };
  const cachedNotificationFeed = readNotificationCache();
  let notificationItems = bodyNotifications.length
    ? bodyNotifications
    : Array.isArray(cachedNotificationFeed?.items)
      ? cachedNotificationFeed.items
      : [];
  let notificationTitle = bodyNotifications.length
    ? bodyNotificationTitle
    : (cachedNotificationFeed?.title || bodyNotificationTitle);
  const getNotificationSignature = () => JSON.stringify(notificationItems);
  const getNotificationsSeen = () => {
    if (!notificationStorageKey) return false;
    try {
      return localStorage.getItem(notificationStorageKey) === getNotificationSignature();
    } catch {
      return false;
    }
  };

  const markNotificationsSeen = () => {
    if (!notificationStorageKey) return;
    try {
      localStorage.setItem(notificationStorageKey, getNotificationSignature());
    } catch {
      // Rien a faire si le stockage n'est pas disponible.
    }
  };

  const setNotificationFeed = (payload) => {
    notificationItems = Array.isArray(payload?.items) ? payload.items : [];
    notificationTitle = typeof payload?.title === "string" && payload.title.trim() !== ""
      ? payload.title
      : "Notifications";
    writeNotificationCache({
      title: notificationTitle,
      items: notificationItems,
    });
    renderNotificationButtons();
  };

  const getUnreadNotificationCount = () => (getNotificationsSeen() ? 0 : notificationItems.length);

  const renderNotificationButtons = () => {
    const unreadCount = getUnreadNotificationCount();
    document.querySelectorAll("[data-notification-button]").forEach((button) => {
      button.innerHTML = `
        <span class="notification-trigger__icon">
          <i class="fa-solid fa-bell"></i>
          ${unreadCount ? `<span class="notification-trigger__count">${escapeHtml(String(unreadCount))}</span>` : ""}
        </span>
      `;
    });
  };

  const buildNotificationsModal = () => {
    const count = notificationItems.length;
    markNotificationsSeen();
    renderNotificationButtons();
    openModal(
      `
        <div class="modal-header">
          <div>
            <h3>${escapeHtml(notificationTitle)}</h3>
            <p class="small">${count ? `${count} element(s) a consulter.` : "Aucune nouvelle notification pour le moment."}</p>
          </div>
          <button class="btn btn-ghost modal-close" data-close-modal>
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div class="notification-feed">
          ${count
            ? notificationItems.map((item) => `
              <article class="notification-card">
                <div class="notification-card__head">
                  <strong>${escapeHtml(item.title || "Information")}</strong>
                  <span class="notification-chip">${escapeHtml(item.meta || "Actualite")}</span>
                </div>
                <p>${escapeHtml(item.text || "Aucun detail disponible pour le moment.")}</p>
              </article>
            `).join("")
            : `<div class="toast-note">Aucune actualite a afficher pour le moment.</div>`}
        </div>
      `,
      { dropdown: true }
    );
  };

  document.querySelectorAll(".nav-actions").forEach((actions) => {
    const accountButton = actions.querySelector("[data-modal-action='account-menu']");

    if (!actions.querySelector("[data-theme-toggle]")) {
      const themeButton = document.createElement("button");
      themeButton.type = "button";
      themeButton.className = "btn btn-ghost theme-toggle";
      themeButton.setAttribute("data-theme-toggle", "true");
      actions.prepend(themeButton);
    }

    if (!actions.querySelector("[data-notification-button]") && roleName) {
      const notificationButton = document.createElement("button");
      notificationButton.type = "button";
      notificationButton.className = "btn btn-ghost notification-trigger";
      notificationButton.setAttribute("data-modal-action", "notifications");
      notificationButton.setAttribute("data-notification-button", "true");
      notificationButton.setAttribute("aria-label", "Notifications");
      notificationButton.setAttribute("title", "Notifications");
      notificationButton.innerHTML = `<span class="notification-trigger__icon"><i class="fa-solid fa-bell"></i></span>`;

      const logoutLink = actions.querySelector('a[href*="login.php"], a[href*="logout.php"]');
      if (logoutLink) {
        actions.insertBefore(notificationButton, logoutLink);
      } else {
        if (accountButton) {
          actions.insertBefore(notificationButton, accountButton);
        } else {
          actions.appendChild(notificationButton);
        }
      }
    }

    if (accountButton) {
      actions.appendChild(accountButton);
    }
  });

  applyTheme(activeTheme);
  renderNotificationButtons();

  if (roleName) {
    fetch(new URL("notifications-feed.php", window.location.href), {
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
    })
      .then((response) => (response.ok ? response.json() : null))
      .then((payload) => {
        if (!payload?.ok || !payload.feed) return;
        setNotificationFeed(payload.feed);
      })
      .catch(() => {
        // Le cache local reste utilise si la recuperation echoue.
      });
  }

  document.querySelectorAll("[data-student-map]").forEach((select) => {
    const targetId = select.dataset.studentTarget;
    const target = targetId ? document.getElementById(targetId) : null;
    const studentMap = parseJson(select.dataset.studentMap || "{}", {});
    if (!target) return;

    const updateStudentOptions = () => {
      const students = studentMap[select.value] || [];
      target.innerHTML = students.length
        ? students.map((student) => `<option value="${escapeHtml(student)}">${escapeHtml(student)}</option>`).join("")
        : `<option value="">Choisir d'abord un module</option>`;
    };

    select.addEventListener("change", updateStudentOptions);
    updateStudentOptions();
  });

  document.querySelectorAll("[data-student-roster]").forEach((wrapper) => {
    // Cette zone remplit dynamiquement les tableaux de notes ou de presence
    // a partir des couples module/classe deja prepares cote PHP.
    const moduleSelect = wrapper.querySelector("[data-roster-module]");
    const classSelect = wrapper.querySelector("[data-roster-class]");
    const typeSelect = wrapper.querySelector("[data-roster-type]");
    const target = wrapper.querySelector("[data-roster-target]");
    const title = wrapper.querySelector("[data-roster-title]");
    const roster = parseJson(wrapper.dataset.studentRoster || "{}", {});
    const rosterMode = wrapper.dataset.rosterMode || "";
    if (!moduleSelect || !classSelect || !target) return;

    const updateRoster = () => {
      const key = `${moduleSelect.value}|${classSelect.value}`;
      const students = roster[key] || [];
      const noteLabel = typeSelect?.selectedOptions?.[0]?.textContent?.trim() || "Note";

      if (title) {
        title.textContent = students.length
          ? `${students.length} etudiant(s) a evaluer`
          : "Selectionnez un module et une classe";
      }

      if (!students.length) {
        target.innerHTML = `
          <tr>
            <td colspan="${rosterMode === "notes-only" ? "2" : "3"}" class="small">Aucun etudiant a afficher pour le moment.</td>
          </tr>
        `;
        return;
      }

      if (rosterMode === "notes-only") {
        const noteType = typeSelect?.value === "exam" ? "exam" : "cc";
        target.innerHTML = students
          .map((student) => {
            const studentName = typeof student === "object" ? student.name : student;
            const studentId = typeof student === "object" ? student.id : "";
            const studentNote = typeof student === "object" ? (student[noteType] ?? "") : "";
            return `
              <tr>
                <td>
                  ${escapeHtml(studentName)}
                  <input type="hidden" name="student_ids[]" value="${escapeHtml(String(studentId))}" />
                </td>
                <td>
                  <input type="number" name="notes[${escapeHtml(String(studentId))}]" min="0" max="20" step="0.25" value="${escapeHtml(String(studentNote ?? ""))}" placeholder="Note /20" />
                </td>
              </tr>
            `;
          })
          .join("");
        return;
      }

      target.innerHTML = students
        .map(
          (student, index) => `
            <tr>
              <td>${escapeHtml(student)}</td>
              <td>
                <select name="presence_${index}">
                  <option value="present">Present</option>
                  <option value="absent">Absent</option>
                </select>
              </td>
              <td>
                <input type="number" name="note_${index}" min="0" max="20" step="0.25" placeholder="${escapeHtml(noteLabel)} /20" />
              </td>
            </tr>
          `
        )
        .join("");
    };

    moduleSelect.addEventListener("change", updateRoster);
    classSelect.addEventListener("change", updateRoster);
    typeSelect?.addEventListener("change", updateRoster);
    updateRoster();
  });

  document.querySelectorAll("[data-absence-manager]").forEach((wrapper) => {
    const responsableSelect = wrapper.querySelector("[data-absence-responsable]");
    const moduleSelect = wrapper.querySelector("[data-absence-module]");
    const dateInput = wrapper.querySelector("[data-absence-date]");
    const timeInput = wrapper.querySelector("[data-absence-time]");
    const rosterTarget = wrapper.querySelector("[data-absence-roster-target]");
    const summaryTarget = wrapper.querySelector("[data-absence-summary-target]");
    const justificationTarget = wrapper.querySelector("[data-absence-justification-target]");
    const totalCount = wrapper.querySelector("[data-absence-total]");
    const studentCount = wrapper.querySelector("[data-absence-students]");
    const context = wrapper.querySelector("[data-absence-context]");
    const toggleButton = wrapper.querySelector("[data-absence-toggle]");
    const summaryPanel = wrapper.querySelector("[data-absence-summary-panel]");
    const responsableValue = wrapper.dataset.absenceResponsableValue || "";
    const rosterMap = parseJson(wrapper.dataset.absenceRoster || "{}", {});
    const totalMap = parseJson(wrapper.dataset.absenceTotals || "{}", {});
    const metaMap = parseJson(wrapper.dataset.absenceMeta || "{}", {});
    const justificationMap = parseJson(wrapper.dataset.absenceJustifications || "{}", {});
    const sessionDateTarget = wrapper.querySelector("[data-absence-session-date]");
    const sessionHourTarget = wrapper.querySelector("[data-absence-session-hour]");
    const metaTargets = Object.fromEntries(
      Array.from(wrapper.querySelectorAll("[data-absence-meta-field]")).map((node) => [
        node.dataset.absenceMetaField,
        node,
      ])
    );

    if ((!responsableSelect && !responsableValue) || !moduleSelect || !rosterTarget) return;

    const getResponsable = () => responsableSelect?.value || responsableValue;
    const getKey = () => `${getResponsable()}|${moduleSelect.value}`;

    const renderSummary = (items) => {
      if (!summaryTarget) return;
      if (!items.length) {
        summaryTarget.innerHTML = `
          <tr>
            <td colspan="3" class="small">Aucune absence pour le moment.</td>
          </tr>
        `;
        return;
      }

      summaryTarget.innerHTML = items
        .map(
          (item) => `
            <tr>
              <td>${escapeHtml(item.prenom)}</td>
              <td>${escapeHtml(item.nom)}</td>
              <td>${escapeHtml(item.total)}</td>
            </tr>
          `
        )
        .join("");
    };

    const renderJustifications = (items) => {
      if (!justificationTarget) return;
      if (!items.length) {
        justificationTarget.innerHTML = `
          <tr>
            <td colspan="6" class="small">Aucun justificatif pour le moment.</td>
          </tr>
        `;
        return;
      }

      justificationTarget.innerHTML = items
        .map(
          (item) => `
            <tr>
              <td>${escapeHtml(item.etudiant)}</td>
              <td>${escapeHtml(item.date)}</td>
              <td>${escapeHtml(item.motif)}</td>
              <td>${escapeHtml(item.statut)}</td>
              <td>${escapeHtml(item.document || "Aucun pour le moment")}</td>
              <td>
                <div class="table-inline-actions">
                  <button class="btn btn-success btn-sm" type="button">Accepter</button>
                  <button class="btn btn-danger btn-sm" type="button">Refuser</button>
                </div>
              </td>
            </tr>
          `
        )
        .join("");
    };

    const updateAbsenceManager = () => {
      const key = getKey();
      const students = rosterMap[key] || [];
      const totals = totalMap[key] || [];
      const meta = metaMap[key] || {};
      const justifications = justificationMap[key] || [];
      const dateLabel = dateInput?.value || "date a definir";
      const timeLabel = timeInput?.value || "heure a definir";

      if (context) {
        context.textContent = moduleSelect.value && getResponsable()
          ? `${moduleSelect.value} - ${getResponsable()} - ${dateLabel} - ${timeLabel}`
          : "Choisissez le responsable, le module, la date et l'heure.";
      }

      if (sessionDateTarget) sessionDateTarget.textContent = dateLabel;
      if (sessionHourTarget) sessionHourTarget.textContent = timeLabel;

      if (studentCount) studentCount.textContent = String(students.length);
      if (totalCount) {
        totalCount.textContent = String(
          totals.reduce((sum, item) => sum + Number(item.total || 0), 0)
        );
      }

      Object.entries(metaTargets).forEach(([field, node]) => {
        const value =
          field === "responsable"
            ? getResponsable() || "Aucun pour le moment"
            : field === "module"
              ? moduleSelect.value || "Aucun pour le moment"
              : meta[field] || "Aucun pour le moment";
        node.textContent = value;
      });

      if (!students.length) {
        rosterTarget.innerHTML = `
          <tr>
            <td colspan="4" class="small">Aucun etudiant pour le moment.</td>
          </tr>
        `;
        renderSummary([]);
        renderJustifications(justifications);
        return;
      }

      rosterTarget.innerHTML = students
        .map(
          (student, index) => `
            <tr>
              <td>${escapeHtml(student.prenom)}</td>
              <td>${escapeHtml(student.nom)}</td>
              <td>${escapeHtml(student.module || moduleSelect.value)}</td>
              <td>
                <select name="presence_${index}">
                  <option value="present">Present</option>
                  <option value="absent">Absent</option>
                </select>
              </td>
            </tr>
          `
        )
        .join("");

      renderSummary(totals);
      renderJustifications(justifications);
    };

    toggleButton?.addEventListener("click", () => {
      const isHidden = summaryPanel?.hasAttribute("hidden");
      if (summaryPanel) {
        if (isHidden) {
          summaryPanel.removeAttribute("hidden");
        } else {
          summaryPanel.setAttribute("hidden", "");
        }
      }
      if (toggleButton) {
        toggleButton.textContent = isHidden ? "Masquer la liste des absences" : "Voir les absences";
      }
    });

    [responsableSelect, moduleSelect, dateInput, timeInput].forEach((field) => {
      field?.addEventListener("change", updateAbsenceManager);
    });

    updateAbsenceManager();
  });

  document.querySelectorAll("[data-session-view]").forEach((wrapper) => {
    // Cote admin, une seance selectionnee recharge les presents/absents sans changer de page.
    const sessionSelect = wrapper.querySelector("[data-session-select]");
    const rosterTarget = wrapper.querySelector("[data-session-roster-target]");
    const summaryMap = parseJson(wrapper.dataset.sessionSummary || "{}", {});
    const rosterMap = parseJson(wrapper.dataset.sessionRoster || "{}", {});
    const metaTargets = Object.fromEntries(
      Array.from(wrapper.querySelectorAll("[data-session-meta]")).map((node) => [node.dataset.sessionMeta, node])
    );

    if (!sessionSelect || !rosterTarget) return;

    const renderSession = () => {
      const sessionId = sessionSelect.value || "";
      const summary = summaryMap[sessionId] || {};
      const roster = rosterMap[sessionId] || [];

      Object.entries(metaTargets).forEach(([field, node]) => {
        const value = summary[field] ?? "Aucun pour le moment";
        node.textContent = String(value);
      });

      if (!roster.length) {
        rosterTarget.innerHTML = `<tr><td class="small" colspan="6">Aucun etudiant pour le moment.</td></tr>`;
        return;
      }

      rosterTarget.innerHTML = roster
        .map(
          (item) => `
            <tr>
              <td>${escapeHtml(item.prenom || "")}</td>
              <td>${escapeHtml(item.nom || "")}</td>
              <td>${escapeHtml(item.presence || "Aucun pour le moment")}</td>
              <td>${escapeHtml(item.motif || "Aucun pour le moment")}</td>
              <td>${item.document_url
                ? `<a class="btn btn-ghost btn-sm" href="${escapeHtml(item.document_url)}" target="_blank" rel="noopener noreferrer">Voir le document</a>`
                : escapeHtml(item.document || "Aucun pour le moment")}</td>
              <td>${escapeHtml(item.decision || "Aucun pour le moment")}</td>
            </tr>
          `
        )
        .join("");
    };

    sessionSelect.addEventListener("change", renderSession);
    renderSession();
  });

  const buildViewModal = (button) => {
    const title = button.dataset.modalTitle || "Details";
    const fields = parseJson(button.dataset.fields || "[]", []);
    const tableHtml = buildPairsTable(
      fields.map((field) => ({
        label: field.label,
        value: field.type === "table" ? buildInnerTable(field) : escapeHtml(field.value),
      }))
    );

    openModal(
      `
        <div class="modal-header">
          <div>
            <h3>${escapeHtml(title)}</h3>
            <p class="small">Consultation des informations.</p>
          </div>
          <button class="btn btn-ghost modal-close" data-close-modal>
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        ${tableHtml}
      `,
      { wide: true }
    );
  };

  const buildLogoutModal = (link) => {
    openModal(`
      <div class="logout-modal">
        <div class="logout-modal__icon">
          <i class="fa-solid fa-right-from-bracket"></i>
        </div>
        <div class="logout-modal__content">
          <h3>Se deconnecter ?</h3>
          <p class="small">Vous allez quitter votre session actuelle.</p>
        </div>
        <div class="logout-modal__actions">
          <button class="btn btn-ghost" type="button" data-close-modal>Annuler</button>
          <a class="btn btn-primary" href="${escapeHtml(link.href)}">Se deconnecter</a>
        </div>
      </div>
    `);
  };

  const buildAccountMenuModal = (button) => {
    const accountHref = button.dataset.accountHref || "#";
    const accountLabel = button.dataset.accountLabel || "Mon compte";
    const accountRole = button.dataset.accountRole || "Compte";
    const accountIcon = button.dataset.accountIcon || "fa-user";
    const logoutHref = button.dataset.logoutHref || "";

    openModal(`
      <div class="account-menu-modal">
        <div class="modal-header">
          <div>
            <h3>${escapeHtml(accountRole)}</h3>
            <p class="small">Choisissez l'action a effectuer sur votre compte.</p>
          </div>
          <button class="btn btn-danger modal-close-icon" type="button" data-close-modal aria-label="Fermer">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div class="account-menu-modal__body">
          <div class="account-menu-modal__role">
            <i class="fa-solid ${escapeHtml(accountIcon)}"></i>
            <span>${escapeHtml(accountRole)}</span>
          </div>
          <div class="logout-modal__actions">
            <a class="btn btn-primary" href="${escapeHtml(accountHref)}">${escapeHtml(accountLabel)}</a>
            ${logoutHref ? `<button class="btn btn-ghost" type="button" data-modal-action="confirm-logout" data-logout-href="${escapeHtml(logoutHref)}"><i class="fa-solid fa-right-from-bracket"></i> Deconnexion</button>` : ""}
          </div>
        </div>
      </div>
    `, { dropdown: true });
  };

  const buildLogoutConfirmModal = (button) => {
    const logoutHref = button.dataset.logoutHref || "";
    if (!logoutHref) return;

    openModal(`
      <div class="logout-modal">
        <div class="logout-modal__icon">
          <i class="fa-solid fa-right-from-bracket"></i>
        </div>
        <div class="logout-modal__content">
          <h3>Se deconnecter ?</h3>
          <p class="small">Voulez-vous vraiment quitter votre session ?</p>
        </div>
        <div class="logout-modal__actions">
          <button class="btn btn-ghost" type="button" data-close-modal>Annuler</button>
          <a class="btn btn-danger" href="${escapeHtml(logoutHref)}"><i class="fa-solid fa-right-from-bracket"></i> Deconnexion</a>
        </div>
      </div>
    `);
  };

  const buildBulletinModal = (button) => {
    const title = button.dataset.modalTitle || "Bulletin";
    const summary = parseJson(button.dataset.bulletinSummary || "[]", []);
    const notes = parseJson(button.dataset.bulletinNotes || "[]", []);

    openModal(
      `
        <div class="modal-header">
          <div>
            <h3>${escapeHtml(title)}</h3>
            <p class="small">Notes detaillees et resultats disponibles.</p>
          </div>
          <button class="btn btn-ghost modal-close" data-close-modal>
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div class="bulletin-sheet">
          <div class="bulletin-sheet__hero">
            <div>
              <p class="bulletin-sheet__eyebrow">NovaSphere University</p>
              <h4>${escapeHtml(title)}</h4>
              <p class="small">Synthese academique des resultats disponibles.</p>
            </div>
            <div class="bulletin-sheet__stamp">Session normale</div>
          </div>
          <div class="bulletin-meta-grid">
            ${summary
        .map(
          (item) => `
                    <div class="bulletin-meta-card">
                      <span>${escapeHtml(item.label)}</span>
                      <strong>${escapeHtml(item.value)}</strong>
                    </div>
                  `
        )
        .join("")}
          </div>
          <div class="bulletin-table-wrap">
          <table class="bulletin-table" style="margin-top:0;">
            <thead>
              <tr>
                <th>Module</th>
                <th>Controle</th>
                <th>TP</th>
                <th>Examen</th>
                <th>Moyenne</th>
              </tr>
            </thead>
            <tbody>
              ${notes
        .map(
          (note) => `
                    <tr>
                      <td>${escapeHtml(note.module)}</td>
                      <td>${escapeHtml(note.cc || "Neant")}</td>
                      <td>${escapeHtml(note.tp || "Neant")}</td>
                      <td>${escapeHtml(note.exam || "Neant")}</td>
                      <td>${escapeHtml(note.average || "Neant")}</td>
                    </tr>
                  `
        )
        .join("")}
            </tbody>
          </table>
          </div>
        </div>
      `,
      { wide: true }
    );
  };

  const buildProfileModal = (button) => {
    const title = button.dataset.modalTitle || "Profil";
    const templateId = button.dataset.profileTemplate;
    const template = templateId ? document.getElementById(templateId) : null;
    if (!template) return;

    openModal(
      `
        <div class="modal-header">
          <div>
            <h3>${escapeHtml(title)}</h3>
            <p class="small">Fiche detaillee du profil.</p>
          </div>
          <button class="btn btn-ghost modal-close" data-close-modal>
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div class="student-modal-card">
          ${template.innerHTML}
        </div>
      `,
      { wide: true }
    );
  };

  const buildInnerTable = (field) => `
    <table class="table" style="margin-top:0;">
      <thead>
        <tr>${field.columns.map((column) => `<th>${escapeHtml(column)}</th>`).join("")}</tr>
      </thead>
      <tbody>
        ${field.rows
      .map(
        (row) => `
              <tr>${row.map((cell) => `<td>${escapeHtml(cell)}</td>`).join("")}</tr>
            `
      )
      .join("")}
      </tbody>
    </table>
  `;

  const submitDashboardAction = async (url, payload) => {
    // Point unique pour les actions AJAX : modifier, supprimer, affecter, etc.
    const formData = new FormData();
    Object.entries(payload || {}).forEach(([key, value]) => {
      if (value !== undefined && value !== null) {
        formData.append(key, value);
      }
    });

    const response = await fetch(url, {
      method: "POST",
      body: formData,
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
    });

    const result = await response.json().catch(() => ({ ok: false, message: "Reponse invalide." }));
    if (!response.ok || !result.ok) {
      throw new Error(result.message || "Impossible d'enregistrer la modification.");
    }

    return result;
  };

  const buildJustifyModal = (button) => {
    const title = button.dataset.modalTitle || "Justifier l'absence";
    const templateId = button.dataset.justifyTemplate;
    const template = templateId ? document.getElementById(templateId) : null;
    if (!template) return;

    openModal(
      `
        <div class="modal-header">
          <div>
            <h3>${escapeHtml(title)}</h3>
            <p class="small">Ajoutez le titre, la description et la piece justificative.</p>
          </div>
          <button class="btn btn-ghost modal-close" data-close-modal>
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div class="student-modal-card" style="padding:18px;">
          ${template.innerHTML}
        </div>
      `,
      { wide: true }
    );
  };

  const buildDocumentModal = (button) => {
    const title = button.dataset.modalTitle || "Consultation du document";
    const templateId = button.dataset.documentTemplate;
    const template = templateId ? document.getElementById(templateId) : null;
    if (!template) return;

    openModal(
      `
        <div class="modal-header">
          <div>
            <h3>${escapeHtml(title)}</h3>
            <p class="small">Consultation du justificatif dans une fenetre dediee.</p>
          </div>
          <button class="btn btn-ghost modal-close" data-close-modal>
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        ${template.innerHTML}
      `,
      { wide: true }
    );
  };

  const buildEditModal = (button) => {
    // Modale riche de modification reutilisee sur plusieurs listes.
    const title = button.dataset.modalTitle || "Modification";
    const fields = parseJson(button.dataset.editFields || "[]", []);
    const saveUrl = button.dataset.saveUrl || "";
    const saveAction = button.dataset.saveAction || "";
    const extraPayload = parseJson(button.dataset.extra || "{}", {});
    const secondaryAction = button.dataset.secondaryAction || "";
    const secondaryLabel = button.dataset.secondaryLabel || "";

    openModal(
      `
        <div class="modal-header">
          <div>
            <h3>${escapeHtml(title)}</h3>
            <p class="small">Modifiez les informations dans une fiche plus claire puis enregistrez.</p>
          </div>
          <button class="btn btn-ghost modal-close" data-close-modal>
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div class="student-modal-card" style="padding:18px;">
          <div class="record-head" style="padding:0; border:none; margin-bottom:8px;">
            <div class="record-identity">
              <div class="record-avatar">
                <i class="fa-solid fa-pen-to-square"></i>
              </div>
              <div>
                <h4>${escapeHtml(title)}</h4>
                <small>Modifiez les informations puis enregistrez.</small>
              </div>
            </div>
            <span class="record-chip">Edition</span>
          </div>
          ${secondaryAction ? `
            <div class="record-actions record-actions--top">
              <button class="btn btn-primary btn-sm" type="button" id="modal-secondary-action">${escapeHtml(secondaryLabel || "Action rapide")}</button>
            </div>
          ` : ""}
        </div>
        <form class="modal-form modal-form--rich" id="modal-edit-form">
          <div class="modal-form-grid">
            ${fields
        .map(
          (field) => {
            const options = Array.isArray(field.options) ? field.options : [];
            if (options.length) {
              return `
                  <label class="field">
                    <span>${escapeHtml(field.label)}</span>
                    <select class="input" name="${escapeHtml(field.key)}">
                      ${options
                        .map(
                          (option) => {
                            const optionValue = typeof option === "object" ? String(option.value ?? "") : String(option);
                            const optionLabel = typeof option === "object" ? String(option.label ?? optionValue) : String(option);
                            const selectedValue = String(field.selectedValue ?? field.value ?? "");
                            return `
                            <option value="${escapeHtml(optionValue)}" ${optionValue === selectedValue || optionLabel === selectedValue ? "selected" : ""}>
                              ${escapeHtml(optionLabel)}
                            </option>
                          `;
                          }
                        )
                        .join("")}
                    </select>
                  </label>
                `;
            }

            return `
                  <label class="field">
                    <span>${escapeHtml(field.label)}</span>
                    <input
                      class="input"
                      type="${escapeHtml(field.inputType || "text")}"
                      name="${escapeHtml(field.key)}"
                      value="${escapeHtml(field.value)}"
                      ${field.readonly ? "readonly" : ""}
                    />
                  </label>
                `;
          }
        )
        .join("")}
          </div>
          <div class="form-actions">
            <button type="button" class="btn btn-ghost" data-close-modal>Annuler</button>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
          </div>
        </form>
      `,
      {
        wide: true,
        onOpen: () => {
          modalContent.querySelector("#modal-secondary-action")?.addEventListener("click", () => {
            closeModal();
            if (secondaryAction === "assign") {
              buildAssignModal(button);
            }
          });

          modalContent.querySelector("#modal-edit-form")?.addEventListener("submit", (event) => {
            event.preventDefault();
            const formData = new FormData(event.currentTarget);
            const payload = { action: saveAction, ...extraPayload };
            fields.forEach((field) => {
              const value = formData.get(field.key);
              if (value !== null) {
                payload[field.key] = value;
              }
            });

            submitDashboardAction(saveUrl, payload)
              .then(() => {
                window.location.reload();
              })
              .catch((error) => {
                const area = modalContent.querySelector(".form-actions");
                if (area && !modalContent.querySelector(".alert-card")) {
                  area.insertAdjacentHTML("beforebegin", `<div class="alert-card alert-card--error">${escapeHtml(error.message)}</div>`);
                }
              });
          });
        },
      }
    );
  };

  const buildDeleteModal = (button) => {
    activeDeleteTarget = button.closest("[data-record]");
    const label = button.dataset.deleteLabel || "cet element";
    const saveUrl = button.dataset.saveUrl || "";
    const deleteAction = button.dataset.deleteAction || "";
    const extraPayload = parseJson(button.dataset.extra || "{}", {});

    openModal(
      `
        <div class="modal-header">
          <div>
            <h3>Confirmer la suppression</h3>
            <p class="small">Cette action retire ${escapeHtml(label)} de la liste actuelle.</p>
          </div>
          <button class="btn btn-ghost modal-close" data-close-modal>
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div class="toast-note toast-note--danger" style="margin-top:0;">
          Voulez-vous vraiment supprimer <strong>${escapeHtml(label)}</strong> ?
        </div>
        <div class="form-actions" style="margin-top:16px;">
          <button type="button" class="btn btn-ghost" data-close-modal>Annuler</button>
          <button type="button" class="btn btn-danger" id="confirm-delete">Supprimer</button>
        </div>
      `,
      {
        onOpen: () => {
          modalContent.querySelector("#confirm-delete")?.addEventListener("click", () => {
            if (!saveUrl || !deleteAction) {
              activeDeleteTarget?.remove();
              closeModal();
              return;
            }

            submitDashboardAction(saveUrl, { action: deleteAction, ...extraPayload })
              .then(() => {
                window.location.reload();
              })
              .catch((error) => {
                const area = modalContent.querySelector(".form-actions");
                if (area && !modalContent.querySelector(".alert-card")) {
                  area.insertAdjacentHTML("beforebegin", `<div class="alert-card alert-card--error">${escapeHtml(error.message)}</div>`);
                }
              });
          });
        },
      }
    );
  };

  const buildAssignModal = (button) => {
    // Modale d'affectation d'un module a un enseignant.
    const title = button.dataset.modalTitle || "Affecter des modules";
    const teacher = button.dataset.teacher || "cet enseignant";
    const modules = parseJson(button.dataset.assignOptions || "[]", []);
    const classes = parseJson(button.dataset.classOptions || "[]", []);
    const saveUrl = button.dataset.saveUrl || "";
    const assignAction = button.dataset.assignAction || "";
    const teacherId = button.dataset.teacherId || "";

    openModal(
      `
        <div class="modal-header">
          <div>
            <h3>${escapeHtml(title)}</h3>
            <p class="small">Selectionnez les informations a affecter a <strong>${escapeHtml(teacher)}</strong>.</p>
          </div>
          <button class="btn btn-ghost modal-close" data-close-modal>
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div class="student-modal-card" style="padding:18px;">
          <div class="record-head" style="padding:0; border:none; margin-bottom:8px;">
            <div class="record-identity">
              <div class="record-avatar"><i class="fa-solid fa-link"></i></div>
              <div>
                <h4>${escapeHtml(teacher)}</h4>
                <small>Selectionnez le module et la classe.</small>
              </div>
            </div>
            <span class="record-chip">Affectation</span>
          </div>
        </div>
        <form class="modal-form modal-form--rich" id="modal-assign-form">
          <div class="modal-form-grid">
            <label class="field">
              <span>Module</span>
              <select class="input" name="module_id">
                <option value="">Choisir un module</option>
                ${modules.map((moduleItem) => `<option value="${escapeHtml(moduleItem.value || "")}">${escapeHtml(moduleItem.label || moduleItem.name || "")}</option>`).join("")}
              </select>
            </label>
            <label class="field">
              <span>Classe</span>
              <select class="input" name="class_id">
                <option value="">Choisir une classe</option>
                ${classes.map((classItem) => `<option value="${escapeHtml(classItem.value || "")}">${escapeHtml(classItem.label || "")}</option>`).join("")}
              </select>
            </label>
          </div>
          <div class="form-actions">
            <button type="button" class="btn btn-ghost" data-close-modal>Annuler</button>
            <button type="submit" class="btn btn-primary">Affecter</button>
          </div>
        </form>
      `,
      {
        wide: true,
        onOpen: () => {
          modalContent.querySelector("#modal-assign-form")?.addEventListener("submit", (event) => {
            event.preventDefault();
            const formData = new FormData(event.currentTarget);
            submitDashboardAction(saveUrl, {
              action: assignAction,
              teacher_id: teacherId,
              module_id: formData.get("module_id"),
              class_id: formData.get("class_id"),
            })
              .then(() => {
                window.location.reload();
              })
              .catch((error) => {
                const area = modalContent.querySelector(".form-actions");
                if (area && !modalContent.querySelector(".alert-card")) {
                  area.insertAdjacentHTML("beforebegin", `<div class="alert-card alert-card--error">${escapeHtml(error.message)}</div>`);
                }
              });
          });
        },
      }
    );
  };



  document.querySelectorAll(".list-toolbar").forEach((toolbar, index) => {
    // Barre de recherche locale sur les lignes deja affichees dans le tableau.
    const panel = toolbar.closest(".module-panel, .panel, .record-card, .info-card");
    const tableBody = panel?.querySelector("tbody");
    const searchButton = toolbar.querySelector("button i.fa-magnifying-glass")?.closest("button");
    const rows = () => Array.from(tableBody?.querySelectorAll("tr[data-record]") || []);
    const applySearch = () => {
      const currentRows = rows();
      const searchQuery = searchWrap?.querySelector("input")?.value?.trim().toLowerCase() || "";

      currentRows.forEach((row) => {
        const rowText = row.textContent?.trim().toLowerCase() || "";
        row.hidden = searchQuery ? !rowText.includes(searchQuery) : false;
      });
    };

    let searchWrap = toolbar.querySelector(".toolbar-search");

    if (searchButton) {
      searchButton.classList.add("toolbar-search-toggle");
      searchButton.setAttribute("aria-label", "Rechercher");
      searchButton.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i>';

      if (!searchWrap) {
        searchWrap = document.createElement("div");
        searchWrap.className = "toolbar-search";
        searchWrap.innerHTML = `
          <input class="input" type="search" placeholder="Rechercher..." aria-label="Champ de recherche ${index + 1}" />
          <button class="btn btn-primary btn-sm" type="button">Lancer</button>
        `;
        searchButton.parentElement?.appendChild(searchWrap);
      }

      searchButton.addEventListener("click", () => {
        const isOpen = searchWrap.classList.toggle("is-open");
        searchButton.classList.toggle("is-active", isOpen);
        if (isOpen) {
          searchWrap.querySelector("input")?.focus();
        }
      });

      const searchInput = searchWrap.querySelector("input");
      const launchButton = searchWrap.querySelector("button");

      launchButton?.addEventListener("click", applySearch);
      searchInput?.addEventListener("keydown", (event) => {
        if (event.key === "Enter") {
          event.preventDefault();
          applySearch();
        }
      });
    }
  });

  document.querySelectorAll("[data-segment-filter]").forEach((switcher) => {
    const filterName = switcher.dataset.segmentFilter || "";
    const panel = switcher.closest(".panel, .record-card, .info-card");
    const rows = () => Array.from(panel?.querySelectorAll("tr[data-record]") || []);

    switcher.querySelectorAll("[data-segment-value]").forEach((button) => {
      button.addEventListener("click", () => {
        const value = button.dataset.segmentValue || "";
        switcher.querySelectorAll("[data-segment-value]").forEach((node) => node.classList.remove("is-active"));
        button.classList.add("is-active");

        rows().forEach((row) => {
          const segment = row.dataset.segment || "";
          const expected = `${filterName}:${value}`;
          row.hidden = value !== "" && segment !== expected;
        });
      });
    });
  });

  document.querySelectorAll("[data-account-form]").forEach((form) => {
    const fields = [...form.querySelectorAll("input, select, textarea")];
    const editButton = form.querySelector("[data-profile-edit]");
    const saveButton = form.querySelector("[data-profile-save]");
    const cancelButton = form.querySelector("[data-profile-cancel]");

    const setEditing = (editing) => {
      form.classList.toggle("is-editing", editing);
      fields.forEach((field) => {
        field.disabled = !editing;
      });
      if (editButton) editButton.hidden = editing;
      if (saveButton) saveButton.hidden = !editing;
      if (cancelButton) cancelButton.hidden = !editing;
    };

    fields.forEach((field) => {
      field.dataset.initialValue = field.value;
      field.disabled = true;
    });

    editButton?.addEventListener("click", () => {
      setEditing(true);
      fields[0]?.focus();
    });

    cancelButton?.addEventListener("click", () => {
      fields.forEach((field) => {
        field.value = field.dataset.initialValue || "";
      });
      setEditing(false);
    });

    saveButton?.addEventListener("click", () => {
      fields.forEach((field) => {
        field.dataset.initialValue = field.value;
      });
      setEditing(false);
    });
  });

  modal.addEventListener("click", (event) => {
    if (event.target === modal) closeModal();
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") closeModal();
  });

  document.addEventListener("click", (event) => {
    const logoutButton = event.target.closest('.nav-actions a[href*="login.php"], .nav-actions a[href*="logout.php"]');
    if (logoutButton && /deconnexion/i.test(logoutButton.textContent)) {
      event.preventDefault();
      buildLogoutModal(logoutButton);
      return;
    }

    const viewButton = event.target.closest("[data-modal-action='view']");
    if (viewButton) {
      buildViewModal(viewButton);
      return;
    }

    const editButton = event.target.closest("[data-modal-action='edit']");
    if (editButton) {
      buildEditModal(editButton);
      return;
    }

    const deleteButton = event.target.closest("[data-modal-action='delete']");
    if (deleteButton) {
      buildDeleteModal(deleteButton);
      return;
    }

    const assignButton = event.target.closest("[data-modal-action='assign']");
    if (assignButton) {
      buildAssignModal(assignButton);
      return;
    }

    const bulletinButton = event.target.closest("[data-modal-action='bulletin']");
    if (bulletinButton) {
      buildBulletinModal(bulletinButton);
      return;
    }

    const profileButton = event.target.closest("[data-modal-action='profile']");
    if (profileButton) {
      buildProfileModal(profileButton);
      return;
    }

    const justifyButton = event.target.closest("[data-modal-action='justify']");
    if (justifyButton) {
      buildJustifyModal(justifyButton);
      return;
    }

    const notificationButton = event.target.closest("[data-modal-action='notifications']");
    if (notificationButton) {
      buildNotificationsModal();
      return;
    }

    const accountButton = event.target.closest("[data-modal-action='account-menu']");
    if (accountButton) {
      buildAccountMenuModal(accountButton);
      return;
    }

    const confirmLogoutButton = event.target.closest("[data-modal-action='confirm-logout']");
    if (confirmLogoutButton) {
      buildLogoutConfirmModal(confirmLogoutButton);
      return;
    }

    const themeButton = event.target.closest("[data-theme-toggle]");
    if (themeButton) {
      const nextTheme = document.documentElement.getAttribute("data-theme") === "dark" ? "light" : "dark";
      applyTheme(nextTheme);
      return;
    }

    const documentButton = event.target.closest("[data-modal-action='document']");
    if (documentButton) {
      buildDocumentModal(documentButton);
      return;
    }

    const trigger = event.target.closest("[data-module-target]");
    if (trigger) {
      const group = trigger.closest("[data-module-group]");
      const targetId = trigger.dataset.moduleTarget;
      if (!group || !targetId) return;

      group.querySelectorAll("[data-module-target]").forEach((button) => {
        button.classList.toggle("is-active", button === trigger);
      });

      group.querySelectorAll(".module-panel").forEach((panel) => {
        panel.classList.toggle("is-active", panel.id === targetId);
      });
    }
  });
});
