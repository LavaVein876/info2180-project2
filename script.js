document.addEventListener("DOMContentLoaded", () => {

  const statusEl = document.getElementById("status");
  const contentEl = document.getElementById("content");

  function setStatus(msg) {
    if (statusEl) statusEl.textContent = msg || "";
  }

  function escapeHTML(s) {
    return String(s ?? "").replace(/[&<>"']/g, (m) => ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#039;"
    }[m]));
  }

  async function fetchJSON(url, options = {}) {
    const res = await fetch(url, options);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const msg = data?.error || `Request failed (${res.status})`;
      throw new Error(msg);
    }
    return data;
  }

  async function loadContacts(filter = "all") {
    setStatus("Loading contacts...");
    const data = await fetchJSON(
      `dashboard.php?format=json&filter=${encodeURIComponent(filter)}`
    );
    renderContactsTable(data.contacts || [], filter);
    setStatus("");
  }

  function renderContactsTable(contacts, filter) {
    if (!contentEl) return;

    if (!contacts.length) {
      contentEl.innerHTML = `<p>No contacts found.</p>`;
      return;
    }

    const rows = contacts.map(c => `
      <tr>
        <td>${escapeHTML(`${c.title ?? ""} ${c.firstname ?? ""} ${c.lastname ?? ""}`.trim())}</td>
        <td>${escapeHTML(c.email ?? "")}</td>
        <td>${escapeHTML(c.company ?? "")}</td>
        <td>${escapeHTML(c.type ?? "")}</td>
        <td>
          <a href="contact.php?id=${encodeURIComponent(c.id)}"
             class="view-contact"
             data-id="${c.id}">
             View
          </a>
        </td>
      </tr>
    `).join("");

    contentEl.innerHTML = `
      <h3>Contacts (${escapeHTML(filter)})</h3>
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Company</th>
            <th>Type</th>
            <th>View</th>
          </tr>
        </thead>
        <tbody>${rows}</tbody>
      </table>
    `;
  }

  async function loadContact(id) {
    setStatus("Loading contact...");
    const data = await fetchJSON(
      `contact.php?format=json&id=${encodeURIComponent(id)}`
    );
    renderContactDetails(data.contact, data.notes || []);
    setStatus("");
  }

  function renderContactDetails(contact, notes) {
    if (!contentEl) return;
    if (!contact) {
      contentEl.innerHTML = "<p>Contact not found.</p>";
      return;
    }

    const name = `${contact.title ?? ""} ${contact.firstname ?? ""} ${contact.lastname ?? ""}`.trim();
    const toggleLabel = (contact.type === "Sales Lead")
      ? "Switch to Support"
      : "Switch to Sales Lead";

    const notesHtml = notes.length
      ? notes.map(n => `
          <div style="margin-bottom:16px;">
            <strong>${escapeHTML(n.author_name ?? "")}</strong><br>
            <p>${escapeHTML(n.comment ?? "").replaceAll("\n", "<br>")}</p>
            <small>${escapeHTML(n.created_at ?? "")}</small>
          </div>
        `).join("")
      : `<p>No notes yet.</p>`;

    contentEl.innerHTML = `
      <h2>${escapeHTML(name)}</h2>

      <p>Created: ${escapeHTML(contact.created_at ?? "")}
         by ${escapeHTML(contact.created_by_name ?? "")}</p>
      <p>Updated: ${escapeHTML(contact.updated_at ?? "")}</p>

      <p>
        <button id="btnAssignToMe" data-id="${contact.id}">Assign to me</button>
        <button id="btnSwitchType" data-id="${contact.id}">
          ${escapeHTML(toggleLabel)}
        </button>
      </p>

      <h3>Contact Info</h3>
      <ul>
        <li><strong>Email:</strong> ${escapeHTML(contact.email ?? "")}</li>
        <li><strong>Telephone:</strong> ${escapeHTML(contact.telephone ?? "")}</li>
        <li><strong>Company:</strong> ${escapeHTML(contact.company ?? "")}</li>
        <li><strong>Type:</strong> ${escapeHTML(contact.type ?? "")}</li>
        <li><strong>Assigned To:</strong> ${escapeHTML(contact.assigned_to_name ?? "")}</li>
      </ul>

      <hr>
      <h3>Notes</h3>
      ${notesHtml}

      <h4>Add a note</h4>
      <textarea id="noteText" rows="5" cols="60" placeholder="Enter details here"></textarea><br><br>
      <button id="btnAddNote" data-id="${contact.id}">Add Note</button>
    `;
  }

  async function postContactAction(id, action, extra = {}) {
    const form = new FormData();
    form.append("id", id);
    form.append("action", action);
    Object.entries(extra).forEach(([k, v]) => form.append(k, v));

    await fetchJSON("contact.php?format=json", {
      method: "POST",
      body: form
    });
  }

  document.addEventListener("click", async (e) => {
    try {
      const filterLink = e.target.closest("[data-filter]");
      if (filterLink) {
        e.preventDefault();
        await loadContacts(filterLink.getAttribute("data-filter") || "all");
        return;
      }

      const viewLink = e.target.closest(".view-contact");
      if (viewLink) {
        e.preventDefault();
        await loadContact(viewLink.getAttribute("data-id"));
        return;
      }

      if (e.target.id === "btnAssignToMe") {
        await postContactAction(e.target.dataset.id, "assign_to_me");
        await loadContact(e.target.dataset.id);
        return;
      }

      if (e.target.id === "btnSwitchType") {
        await postContactAction(e.target.dataset.id, "switch_type");
        await loadContact(e.target.dataset.id);
        return;
      }

      if (e.target.id === "btnAddNote") {
        const id = e.target.dataset.id;
        const comment = document.getElementById("noteText")?.value || "";
        await postContactAction(id, "add_note", { comment });
        await loadContact(id);
        return;
      }
    } catch (err) {
      setStatus(err.message || "Something went wrong.");
    }
  });

  loadContacts("all").catch(err =>
    setStatus(err.message || "Failed to load contacts.")
  );

});
