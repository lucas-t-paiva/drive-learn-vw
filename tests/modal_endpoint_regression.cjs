const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require('C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1123-915-0_26.1123.915.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/playwright');

(async () => {
  const browser = await chromium.launch({ channel: 'msedge', headless: true });
  try {
    for (const scenario of [
      { name: 'próprio usuário, sem action HTML', id: '1', action: '', endpoint: 'https://local.test/sistema/usuarios?q=teste' },
      { name: 'outro usuário, sem action HTML', id: '2', action: '', endpoint: 'https://local.test/sistema/usuarios?q=teste' },
      { name: 'action relativa', id: '2', action: 'action="usuarios"', endpoint: 'https://local.test/sistema/usuarios' },
      { name: 'action absoluta', id: '2', action: 'action="https://local.test/usuarios"', endpoint: 'https://local.test/usuarios' },
      { name: 'envio de foto', id: '2', action: '', photo: true, endpoint: 'https://local.test/sistema/usuarios?q=teste' },
    ]) {
      const page = await browser.newPage();
      await page.route('**/*', route => route.fulfill({ contentType: 'text/html', body: `
        <div class="modal"><form method="post" ${scenario.action} data-user-form>
          <input name="action" value="update"><input name="id" value="${scenario.id}">
          <input name="csrf" value="token"><input name="nome" value="Pessoa">
          <label>E-mail<input name="email" value="pessoa@example.com"></label>
          <input name="empresa_ids[]" value="8"><input name="perfil_empresa[8]" value="3">
          <input type="file" name="foto"><button type="submit">Salvar</button>
        </form></div><input data-session-user value="1">` }));
      await page.goto('https://local.test/sistema/usuarios?q=teste');
      await page.evaluate(() => {
        window.fetch = async (url, options) => {
          window.sent = { url: String(url), multipart: options.body instanceof FormData,
            fields: [...options.body.keys()], action: options.body.get('action'), id: options.body.get('id') };
          return new Response(JSON.stringify({ ok: false, message: 'Validação de teste; sem gravação.' }),
            { status: 422, headers: { 'Content-Type': 'application/json' } });
        };
      });
      await page.addScriptTag({ path: path.resolve(__dirname, '../public/assets/js/modal-validation.js') });
      if (scenario.photo) await page.setInputFiles('[name=foto]', { name: 'foto.png', mimeType: 'image/png', buffer: Buffer.from('test') });
      await page.click('button[type=submit]');
      await page.waitForSelector('[data-modal-error]');
      const sent = await page.evaluate(() => window.sent);
      assert.equal(sent.url, scenario.endpoint, scenario.name);
      assert.equal(sent.action, 'update');
      assert.equal(sent.id, scenario.id);
      assert.equal(sent.multipart, !!scenario.photo);
      assert.equal(sent.fields.includes('empresa_ids[]'), scenario.id !== '1');
      assert.equal(await page.inputValue('[name=nome]'), 'Pessoa');
      console.log('OK: ' + scenario.name);
      await page.close();
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
