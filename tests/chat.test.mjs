import assert from "node:assert/strict";
import { randomUUID } from "node:crypto";
import { test } from "node:test";

const baseUrl = process.env.CHAT_TEST_URL;
if (!baseUrl) throw new Error("Set CHAT_TEST_URL to a disposable test instance.");
const root = new URL("/", baseUrl);
const api = new URL("api.php", root);

async function newSession() {
  const page = await fetch(root);
  assert.equal(page.status, 200);
  let cookie = page.headers.get("set-cookie")?.split(";")[0];
  const token = (await page.text()).match(/name="csrf-token" content="([^"]+)"/)?.[1];
  assert.ok(cookie && token);

  async function send(data, csrf = token) {
    const response = await fetch(api, {
      method: "POST",
      headers: { Cookie: cookie, "Content-Type": "application/json", "X-CSRF-Token": csrf },
      body: JSON.stringify(data),
    });
    const newCookie = response.headers.get("set-cookie");
    if (newCookie) cookie = newCookie.split(";")[0];
    return response;
  }

  async function read() {
    const response = await fetch(api, { headers: { Cookie: cookie } });
    assert.equal(response.status, 200);
    return response.json();
  }

  return { send, read };
}

test("isolated sessions can join and exchange messages", async () => {
  const first = await newSession();
  const second = await newSession();
  assert.equal((await first.send({ action: "send", message: "no name" })).status, 401);
  assert.equal((await first.send({ action: "join", name: " " })).status, 400);
  assert.equal((await first.send({ action: "join", name: "ignored" }, "wrong")).status, 403);
  assert.equal((await first.send({ action: "join", name: "Alice" })).status, 200);
  assert.equal((await second.send({ action: "join", name: "Bob" })).status, 200);
  assert.equal((await first.send({ action: "send", message: " " })).status, 400);
  assert.equal((await first.send({ action: "send", message: "x".repeat(1001) })).status, 400);
  const message = `<sample> ${randomUUID()}`;
  assert.equal((await first.send({ action: "send", message })).status, 201);
  const data = await second.read();
  assert.equal(data.name, "Bob");
  assert.ok(data.messages.some(item => item.display_name === "Alice" && item.message === message));
  assert.equal((await first.send({ action: "leave" })).status, 200);
  assert.equal((await first.send({ action: "send", message: "after leave" })).status, 401);
});
