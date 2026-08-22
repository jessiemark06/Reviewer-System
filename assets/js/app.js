(() => {
  const file = document.querySelector('#document') || document.querySelector('#pdf');
  if (file) {
    file.addEventListener('change', () => {
      const selected = file.files[0];
      const label = document.querySelector('#file-name');
      if (!selected) return;
      if (selected.size > 100 * 1024 * 1024 || !(/\.(pdf|doc|docx)$/i.test(selected.name))) {
        alert('Please choose a PDF, DOC, or DOCX smaller than 100 MB.');
        file.value = '';
        label.textContent = 'Text-based PDFs only · maximum 25 MB';
        return;
      }
      label.textContent = selected.name;
    });
    const uploadForm = document.querySelector('#upload-form');
    let clickedButton = null;
    uploadForm.querySelectorAll('button[type="submit"]').forEach(button => {
      button.addEventListener('click', () => { clickedButton = button; });
    });
    uploadForm.addEventListener('submit', event => {
      if (!file.files.length) {
        event.preventDefault();
        return;
      }
      const button = clickedButton || event.submitter || event.currentTarget.querySelector('button');
      const action = document.createElement('input');
      action.type = 'hidden';
      action.name = 'action';
      action.value = button.value;
      event.currentTarget.appendChild(action);
      button.disabled = true;
      button.textContent = 'Generating…';
      document.querySelector('#loading').hidden = false;
    });
  }

  const holder = document.querySelector('#questions-data');
  if (!holder) return;
  const questions = JSON.parse(holder.dataset.questions);
  const form = document.querySelector('#exam-form');
  const panel = document.querySelector('#question-panel');
  let current = 0;
  const answers = {};
  const esc = value => String(value).replace(/[&<>'"]/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[character]));

  function render() {
    current = Math.max(0, Math.min(current, questions.length - 1));
    const question = questions[current];
    const saved = answers[current] || '';
    document.querySelector('#counter').textContent = `Question ${current + 1} of ${questions.length}`;
    document.querySelector('#progress-bar').style.width = `${((current + 1) / questions.length) * 100}%`;
    let body = `<h1>${esc(question.question)}</h1>`;
    if (question.type === 'identification') {
      body += `<input class="answer-input" name="answers[${current}]" value="${esc(saved)}" placeholder="Type your answer">`;
    } else {
      body += '<div class="choices">' + question.choices.map(choice => `<label><input type="radio" name="answers[${current}]" value="${esc(choice)}" ${saved === choice ? 'checked' : ''}> <span>${esc(choice)}</span></label>`).join('') + '</div>';
    }
    panel.innerHTML = body;
    document.querySelector('#previous').disabled = current === 0;
    document.querySelector('#next').hidden = current >= questions.length - 1;
    document.querySelector('#submit').hidden = current !== questions.length - 1;
    panel.querySelectorAll('input').forEach(input => input.addEventListener('input', () => { answers[current] = input.value; }));
  }

  document.querySelector('#previous').onclick = () => { if (current > 0) { current--; render(); } };
  document.querySelector('#next').onclick = () => { if (current < questions.length - 1) { current++; render(); } };
  form.addEventListener('submit', event => {
    if (!confirm('Submit your exam? You cannot change answers afterward.')) {
      event.preventDefault();
      return;
    }
    Object.entries(answers).forEach(([index, answer]) => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = `answers[${index}]`;
      input.value = answer;
      form.appendChild(input);
    });
    document.querySelector('#submit').disabled = true;
  });
  render();
})();
