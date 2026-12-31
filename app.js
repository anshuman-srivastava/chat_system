const status = document.querySelector("#status");
const joinPanel = document.querySelector("#join-panel");
const chatPanel = document.querySelector("#chat-panel");
const joinForm = document.querySelector("#join-form");
const messageForm = document.querySelector("#message-form");
const messageList = document.querySelector("#messages");
const token = document.querySelector('meta[name="csrf-token"]').content;
let currentName = null;
let lastMessages = "";
let loading = false;
let refreshQueued = false;
let sessionVersion = 0;

function showStatus(message, isError = false) {
  status.textContent = message;
  status.className = isError ? "error" : "";
}

async function request(options) {
  const response = await fetch("api.php", options);
  let result;
  try {
    result = await response.json();
  } catch {
    throw new Error("The server returned an invalid response.");
  }
  if (!response.ok) throw new Error(result.error || `Request failed (${response.status}).`);
  return result;
}

function post(data) {
  return request({
    method: "POST",
    headers: { "Content-Type": "application/json", "X-CSRF-Token": token },
    body: JSON.stringify(data),
  });
}

function setName(name) {
  currentName = name;
  joinPanel.hidden = name !== null;
  chatPanel.hidden = name === null;
  document.querySelector("#current-name").textContent = name || "";
}

function renderMessages(messages) {
  const serialized = JSON.stringify(messages);
  if (serialized === lastMessages) return;
  const atBottom = messageList.scrollHeight - messageList.scrollTop - messageList.clientHeight < 40;
  const firstRender = lastMessages === "";
  lastMessages = serialized;
  messageList.replaceChildren();
  for (const message of messages) {
    const item = document.createElement("li");
    const heading = document.createElement("div");
    const name = document.createElement("strong");
    const time = document.createElement("span");
    const text = document.createElement("p");
    name.textContent = message.display_name;
    time.textContent = message.created_at;
    text.textContent = message.message;
    heading.className = "message-heading";
    heading.append(name, time);
    item.append(heading, text);
    messageList.append(item);
  }
  if (atBottom || firstRender) messageList.scrollTop = messageList.scrollHeight;
}

async function refresh() {
  if (loading) {
    refreshQueued = true;
    return;
  }
  loading = true;
  const version = sessionVersion;
  try {
    const data = await request();
    if (version !== sessionVersion) return;
    setName(data.name);
    renderMessages(data.messages);
    showStatus(data.name ? "Connected. Messages refresh every three seconds." : "Choose a display name to join.");
  } catch (error) {
    if (version === sessionVersion) showStatus(`Could not load messages: ${error.message}`, true);
  } finally {
    loading = false;
    if (refreshQueued) {
      refreshQueued = false;
      refresh();
    }
  }
}

joinForm.addEventListener("submit", async event => {
  event.preventDefault();
  const button = joinForm.querySelector("button");
  button.disabled = true;
  try {
    const result = await post({ action: "join", name: document.querySelector("#display-name").value });
    sessionVersion++;
    setName(result.name);
    lastMessages = "";
    await refresh();
  } catch (error) {
    showStatus(`Could not join: ${error.message}`, true);
  } finally {
    button.disabled = false;
  }
});

messageForm.addEventListener("submit", async event => {
  event.preventDefault();
  const button = document.querySelector("#send");
  button.disabled = true;
  try {
    await post({ action: "send", message: document.querySelector("#message").value });
    messageForm.reset();
    await refresh();
  } catch (error) {
    showStatus(`Could not send message: ${error.message}`, true);
  } finally {
    button.disabled = false;
  }
});

document.querySelector("#leave").addEventListener("click", async event => {
  const button = event.currentTarget;
  button.disabled = true;
  try {
    await post({ action: "leave" });
    sessionVersion++;
    setName(null);
    messageList.replaceChildren();
    lastMessages = "";
    showStatus("Choose a display name to join.");
  } catch (error) {
    showStatus(`Could not change name: ${error.message}`, true);
  } finally {
    button.disabled = false;
  }
});

refresh();
setInterval(() => { if (currentName && !document.hidden) refresh(); }, 3000);
