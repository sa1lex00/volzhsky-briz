const menu = document.querySelector('#menu');
const nav = document.querySelector('#nav');
const form = document.querySelector('#booking-form');
const statusText = document.querySelector('#status');
const submit = form.querySelector('button');

function setMenu(open) {
  nav.classList.toggle('open', open);
  menu.setAttribute('aria-expanded', open);
  menu.textContent = open ? '× Закрыть' : '☰ Меню';
}

menu.onclick = () => setMenu(!nav.classList.contains('open'));
nav.onclick = () => setMenu(false);
document.addEventListener('keydown', event => {
  if (event.key === 'Escape') setMenu(false);
});

// Дата и время прогулки указываются по Волгограду.
const now = new Date(Date.now() + 3 * 60 * 60 * 1000);
form.elements.date.min = now.toISOString().slice(0, 10);

document.querySelectorAll('[data-vessel]').forEach(link => {
  link.onclick = () => {
    form.elements.vessel.value = link.dataset.vessel;
    statusText.textContent = '';
  };
});

function showMessage(message, error) {
  statusText.textContent = message;
  statusText.classList.toggle('error', error);
}

form.addEventListener('input', () => statusText.textContent = '');
form.addEventListener('submit', async event => {
  event.preventDefault();
  const f = new FormData(form);
  const body = ['Инвентарь: '+f.get('vessel'), 'Дата: '+f.get('date'), 'Время: '+f.get('time'), 'Имя: '+f.get('name'), 'Телефон: '+f.get('phone')].join('\n');
  showMessage('Проверьте и отправьте письмо в почтовой программе. Если она не открылась, используйте контакты ниже.', false);
  location.href = form.action + '?subject=' + encodeURIComponent('Заявка на прогулку') + '&body=' + encodeURIComponent(body);
});

const letter = document.querySelector('#letter');
letter.onsubmit = event => {
  event.preventDefault();
  location.href = letter.action + '?body=' + encodeURIComponent(letter.elements.body.value);
};
