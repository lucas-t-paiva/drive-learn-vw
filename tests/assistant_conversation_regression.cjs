const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require('C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1123-915-0_26.1123.915.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/playwright');

(async () => {
  const browser = await chromium.launch({ channel: 'msedge', headless: true });
  try {
    for (const withComment of [true, false]) {
      const page = await browser.newPage();
      const requests = [];
      let loads = 0;
      await page.route('https://local.test/**', async route => {
        if (route.request().method() === 'GET') {
          loads++;
          await route.fulfill({ contentType: 'text/html; charset=utf-8', body: `<button data-assistant-open>Abrir</button><div class="assistant-backdrop" hidden></div>
            <aside data-assistant-panel data-user-id="1" data-endpoint="/assistente-evento">
            <button data-assistant-close>Fechar</button>
            <div data-assistant-messages><article>Olá! O que você deseja fazer?
            <button type="button" data-assistant-action="start_consult">Consultar o Drive Learn</button>
            <button type="button" data-assistant-action="start_report">Reportar problema ou melhoria</button></article></div>
            <form data-assistant-form><input name="csrf" value="token"><div data-assistant-status>Até 20 consultas por dia</div>
            <textarea name="pergunta"></textarea><button type="button" data-assistant-mic>Falar</button>
            <label><span data-assistant-file-label>Anexar evidência</span><input type="file" data-assistant-files name="assistant_attachments[]"></label>
            <input type="checkbox" data-assistant-speak><button type="submit">Enviar</button></form></aside>` });
          return;
        }
        const body = route.request().postData() || '';
        const value = name => body.match(new RegExp(`name="${name}"\\r\\n\\r\\n([^\\r\\n]*)`))?.[1] || '';
        const action = value('assistant_action'), question = value('pergunta');
        requests.push({ action, question });
        let result;
        if (action === 'close_yes') result = { answer: 'Avalie o atendimento.', options: [{ action: 'rate_5', label: '5 · Excelente' }] };
        else if (action === 'rate_5') result = { answer: 'Comentário opcional.', options: [{ action: 'rate_skip', label: 'Encerrar sem comentário' }] };
        else if (action === 'rate_skip' || question === 'Atendimento muito útil') result = { answer: 'Atendimento encerrado.', closed: true };
        else if (action === 'start_consult') result = { answer: 'Faça uma nova pergunta.' };
        else if (action === 'start_report') result = { answer: 'O que você deseja registrar?', options: [{ action: 'report_type_falha', label: 'Reportar uma falha' }] };
        else if (action === 'report_type_falha') result = { answer: 'Isso aconteceu em um veículo ou sistema?' };
        else result = { answer: 'Resposta do catálogo.', ask_close: true };
        await route.fulfill({ json: { ok: true, remaining: 7, local: true, ...result } });
      });
      await page.goto('https://local.test/');
      await page.addScriptTag({ path: path.resolve(__dirname, '../public/assets/js/assistant.js') });
      const clickAction = action => page.locator(`[data-assistant-action="${action}"]:enabled`).click();
      const textarea = page.locator('textarea');
      await page.locator('[data-assistant-open]').click();
      await clickAction('start_consult');
      await page.getByText('Faça uma nova pergunta.').waitFor();
      await textarea.fill('Quais os modelos do catálogo?');
      await textarea.press('Enter');
      await clickAction('close_yes');
      await clickAction('rate_5');
      await page.locator('[data-assistant-action="rate_skip"]:enabled').waitFor();
      if (withComment) {
        await textarea.fill('Atendimento muito útil');
        await textarea.press('Enter');
      } else await clickAction('rate_skip');
      await page.locator('[data-assistant-action="new_conversation"]:enabled').waitFor();
      assert.equal(await textarea.isDisabled(), true);
      assert.equal(await page.locator('[data-assistant-action]:enabled').count(), 1);
      await page.locator('aside [data-assistant-close]').click();
      await page.locator('[data-assistant-open]').click();
      const completedCount = requests.length;
      await clickAction('new_conversation');
      assert.equal(requests.length, completedCount, 'Reabrir não deve disparar um relato ou consulta.');
      assert.equal(await page.locator('[data-assistant-messages]').innerText(), 'Olá! O que você deseja fazer? Consultar o Drive Learn Reportar problema ou melhoria');
      assert.match(await page.locator('[data-assistant-status]').textContent(), /7 consulta/);
      assert.equal(await textarea.isEnabled(), true);
      assert.equal(await page.locator('[data-assistant-mic]').isEnabled(), true);
      assert.equal(await page.locator('[data-assistant-files]').isEnabled(), true);
      if (withComment) {
        await clickAction('start_report');
        await clickAction('report_type_falha');
        await page.getByText('Isso aconteceu em um veículo ou sistema?').waitFor();
        assert.equal(requests.at(-1).action, 'report_type_falha');
      } else {
        await clickAction('start_consult');
        await page.getByText('Faça uma nova pergunta.').waitFor();
        await textarea.fill('Quero comparar modelos 6x4.');
        await textarea.press('Enter');
        await page.getByText('Resposta do catálogo.').waitFor();
        assert.equal(requests.at(-1).question, 'Quero comparar modelos 6x4.');
      }
      assert.equal(loads, 1, 'A página não deve ser recarregada.');
      console.log(`OK: encerrou ${withComment ? 'com comentário e abriu relato' : 'sem comentário e fez nova consulta'}`);
      await page.close();
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
