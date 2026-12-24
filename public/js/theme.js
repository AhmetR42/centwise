// Apply the saved theme before the first paint to avoid a flash.
try {
  const saved = JSON.parse(localStorage.getItem('centwise:prefs') || '{}');
  document.documentElement.dataset.theme = saved.theme === 'dark' ? 'dark' : 'light';
  if (saved.motion === 'reduced') document.documentElement.dataset.motion = 'reduced';
} catch (e) {}
