// ===== live fail2ban simulation: failed logins -> 5 strikes -> firewall ban =====
(() => {
  const log = document.getElementById('f2bLog');
  const bansEl = document.getElementById('f2bBans');
  const countEl = document.getElementById('f2bCount');
  if (!log) return;

  const rnd = n => Math.floor(Math.random() * n);
  const users = ['root', 'admin', 'ubuntu', 'test', 'oracle', 'postgres', 'ftpuser', 'pi'];
  const attackers = new Map(); // ip -> fail count
  const bans = new Map();      // ip -> seconds left
  let blocked = 0;

  const newIp = () => rnd(200) + 3 + '.' + rnd(255) + '.' + rnd(255) + '.' + (rnd(253) + 1);
  const ts = () => {
    const d = new Date();
    return 'Jul 26 ' + d.toTimeString().slice(0, 8);
  };
  const line = (html, cls) => {
    const el = document.createElement('div');
    el.className = 'log-line' + (cls ? ' ' + cls : '');
    el.innerHTML = html;
    log.appendChild(el);
    while (log.children.length > 90) log.removeChild(log.firstChild);
    log.scrollTop = log.scrollHeight;
  };

  function renderBans() {
    bansEl.innerHTML = '';
    if (!bans.size) {
      bansEl.innerHTML = '<div class="ban-empty">no active bans — jail is watching…</div>';
      return;
    }
    for (const [ip, sec] of bans) {
      const d = document.createElement('div');
      d.className = 'ban-item';
      d.innerHTML = '<span class="ban-ip">⛔ ' + ip + '</span>' +
        '<span class="ban-when">unban in ' + Math.floor(sec / 60) + ':' + String(sec % 60).padStart(2, '0') + '</span>';
      bansEl.appendChild(d);
    }
  }

  function attempt() {
    // mostly reuse an active attacker so bans actually trigger
    let ip;
    const active = [...attackers.keys()];
    if (active.length && Math.random() < 0.72) ip = active[rnd(active.length)];
    else if (active.length < 4) { ip = newIp(); attackers.set(ip, 0); }
    else ip = active[rnd(active.length)];

    if (bans.has(ip)) return; // firewall drops it silently

    const fails = attackers.get(ip) + 1;
    attackers.set(ip, fails);
    const user = users[rnd(users.length)];
    line('<span class="log-time">' + ts() + '</span> proxy-01 sshd[' + (1000 + rnd(9000)) + ']: ' +
      '<span class="log-warn">Failed password</span> for ' +
      (Math.random() < 0.5 ? 'invalid user ' : '') + user +
      ' from <span class="log-info">' + ip + '</span> port ' + (40000 + rnd(20000)) + ' ssh2' +
      ' <span class="t-mut">(' + fails + '/5)</span>');

    if (fails >= 5) {
      attackers.delete(ip);
      bans.set(ip, 90 + rnd(120));
      blocked++;
      countEl.textContent = blocked;
      line('<span class="log-time">' + ts() + '</span> fail2ban.actions [sshd] ' +
        '<span class="log-err">Ban ' + ip + '</span> — iptables -I f2b-sshd -s ' + ip + ' -j REJECT', 'f2b-ban');
      renderBans();
    }
  }

  function goodLogin() {
    line('<span class="log-time">' + ts() + '</span> proxy-01 sshd[' + (1000 + rnd(9000)) + ']: ' +
      '<span class="log-ok">Accepted publickey</span> for piyush from 10.0.1.' + (2 + rnd(250)) + ' port 52210 ssh2');
  }

  // countdown + unban
  setInterval(() => {
    let changed = false;
    for (const [ip, sec] of bans) {
      if (sec <= 1) {
        bans.delete(ip);
        line('<span class="log-time">' + ts() + '</span> fail2ban.actions [sshd] ' +
          '<span class="log-info">Unban ' + ip + '</span> — bantime expired');
        changed = true;
      } else bans.set(ip, sec - 1);
    }
    renderBans();
  }, 1000);

  // traffic loop
  (function loop() {
    Math.random() < 0.12 ? goodLogin() : attempt();
    setTimeout(loop, 500 + rnd(1100));
  })();

  line('<span class="log-ok">fail2ban is active</span> — jails: sshd, apache-auth · maxretry=5 · watching auth.log');
  renderBans();
})();
