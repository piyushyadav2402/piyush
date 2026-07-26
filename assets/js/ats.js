// ===== live ATS score: rates the resume data while editing, points at lost marks =====
(() => {
  if (!window._collectPortfolio) return;

  const VERBS = ['managed', 'designed', 'deployed', 'configured', 'implemented', 'migrated', 'developed',
    'built', 'automated', 'monitored', 'maintained', 'optimized', 'improved', 'created', 'led',
    'administered', 'secured', 'hardened', 'integrated', 'resolved', 'reduced', 'increased',
    'connected', 'generated', 'ensured', 'handled', 'delivered', 'performed', 'installed', 'supported'];
  const KEYWORDS = ['aws', 'ec2', 's3', 'vpc', 'linux', 'ubuntu', 'rhel', 'apache', 'mysql', 'dns',
    'ssl', 'ssh', 'bash', 'cron', 'rsync', 'backup', 'firewall', 'fail2ban', 'cloudflare',
    'load balancer', 'auto scaling', 'reverse proxy', 'monitoring', 'migration', 'uptime',
    'networking', 'security', 'troubleshooting', 'certbot', 'route 53'];

  const wc = s => (s || '').trim().split(/\s+/).filter(Boolean).length;

  // each check: {sec, secId, max, got, msg (when not full marks)}
  function score(d) {
    const R = [];
    const add = (sec, secId, max, got, msg) =>
      R.push({ sec, secId, max, got: Math.max(0, Math.min(max, Math.round(got * 10) / 10)), msg });

    // ---- contact (15) ----
    const c = d.contact;
    add('Contact', 'sec-contact', 5, /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(c.email) ? 5 : 0, 'Add a valid email address');
    add('Contact', 'sec-contact', 4, (c.phone.replace(/\D/g, '').length >= 10) ? 4 : 0, 'Add a phone number with country code');
    add('Contact', 'sec-contact', 4, /linkedin\.com/i.test(c.linkedin) ? 4 : 0, 'Add your LinkedIn profile URL');
    add('Contact', 'sec-contact', 2, c.location ? 2 : 0, 'Add your city/location');

    // ---- summary (12) ----
    const sumText = d.profile.summary.join(' ');
    const sw = wc(sumText);
    add('Summary', 'sec-profile', 8, (sw >= 25 && sw <= 90) ? 8 : (sw >= 10 && sw <= 130 ? 4 : 0),
      sw < 25 ? `Summary too short (${sw} words — aim for 25–90)` : `Summary too long (${sw} words — aim for 25–90)`);
    add('Summary', 'sec-profile', 4, /system administrator|cloud|devops|infrastructure/i.test(sumText) ? 4 : 0,
      'Mention your target job title (e.g. "System Administrator", "Cloud") in the summary');

    // ---- experience (26) ----
    const jobs = d.experience;
    const complete = jobs.filter(j => j.role && j.org && j.period).length;
    add('Experience', 'sec-exp', 5, jobs.length ? (complete === jobs.length ? 5 : 2) : 0,
      jobs.length ? 'Every job needs title, company AND period (ATS reads dates)' : 'Add at least one job');
    const bullets = jobs.flatMap(j => j.points);
    add('Experience', 'sec-exp', 4, Math.min(4, bullets.length / 5 * 4),
      `Only ${bullets.length} bullet points — aim for 5+ across your experience`);
    const verbStarts = bullets.filter(b => VERBS.includes((b.trim().split(/\s+/)[0] || '').toLowerCase().replace(/[^a-z]/g, ''))).length;
    const vr = bullets.length ? verbStarts / bullets.length : 0;
    add('Experience', 'sec-exp', 8, vr * 8,
      `${bullets.length - verbStarts} bullet(s) don't start with an action verb (Managed, Deployed, Configured…)`);
    const quantified = bullets.filter(b => /\d/.test(b)).length;
    add('Experience', 'sec-exp', 6, Math.min(6, quantified / 3 * 6),
      `Only ${quantified} bullet(s) contain numbers — quantify results (uptime %, counts, time saved)`);
    const long = bullets.filter(b => wc(b) > 40).length;
    add('Experience', 'sec-exp', 3, long === 0 ? 3 : Math.max(0, 3 - long * 1.5),
      `${long} bullet(s) longer than 40 words — ATS and recruiters prefer concise lines`);

    // ---- skills (17) ----
    const items = d.skills.flatMap(g => g.items);
    add('Skills', 'sec-skills', 5, Math.min(5, items.length / 12 * 5),
      `Only ${items.length} skills listed — aim for 12+`);
    const all = JSON.stringify(d).toLowerCase();
    const hits = KEYWORDS.filter(k => all.includes(k)).length;
    add('Skills', 'sec-skills', 12, Math.min(12, hits / 20 * 12),
      `${hits}/${KEYWORDS.length} sysadmin/cloud keywords found — add missing ones you actually use (` +
      KEYWORDS.filter(k => !all.includes(k)).slice(0, 5).join(', ') + '…)');

    // ---- education (5) ----
    add('Education', 'sec-edu', 5, d.education.length ? 5 : 0, 'Add education / certifications');

    // ---- projects (8) ----
    add('Projects', 'sec-proj', 4, Math.min(4, d.projects.length / 3 * 4), `Only ${d.projects.length} project(s) — aim for 3+`);
    const tagged = d.projects.filter(p => p.tags.length >= 2).length;
    add('Projects', 'sec-proj', 2, d.projects.length && tagged / d.projects.length >= 0.6 ? 2 : 0,
      'Give each project at least 2 technology tags');
    const goodDesc = d.projects.filter(p => wc(p.desc) >= 10).length;
    add('Projects', 'sec-proj', 2, d.projects.length && goodDesc === d.projects.length ? 2 : 1,
      'Some project descriptions are under 10 words');

    // ---- structure & extras (17) ----
    add('Profile', 'sec-profile', 3, d.profile.name.trim().split(/\s+/).length >= 2 ? 3 : 0, 'Use your full name (first + last)');
    add('Profile', 'sec-profile', 2, d.profile.roles.length >= 2 ? 2 : 0, 'List at least 2 role titles');
    add('Profile', 'sec-profile', 2, d.profile.tagline ? 2 : 0, 'Add a tagline / headline');
    add('Stats', 'sec-stats', 3, d.stats.filter(s => /\d/.test(s.value)).length >= 3 ? 3 : 0,
      'Keep at least 3 numeric achievement stats');
    add('Extras', 'sec-edu', 2, d.languages.length ? 2 : 0, 'List languages');
    add('Extras', 'sec-edu', 1, d.interests.length ? 1 : 0, 'Add 1–2 interests (optional but humanizing)');
    add('About', 'sec-facts', 4, d.facts.length >= 4 ? 4 : d.facts.length, 'Keep 4+ profile facts (location, role, company…)');

    const total = Math.round(R.reduce((a, r) => a + r.got, 0));
    return { total, checks: R };
  }

  // ---- panel UI ----
  const panel = document.createElement('div');
  panel.className = 'card ats-panel';
  panel.innerHTML =
    '<div class="ats-head">' +
      '<div class="ats-gauge"><svg viewBox="0 0 120 120">' +
        '<circle class="ats-track" cx="60" cy="60" r="52"/>' +
        '<circle class="ats-arc" id="atsArc" cx="60" cy="60" r="52"/>' +
      '</svg><div class="ats-num"><span id="atsScore">0</span><small>/100</small></div></div>' +
      '<div class="ats-info">' +
        '<h3>ATS SCORE <span class="ats-state" id="atsState"></span></h3>' +
        '<p class="ats-sub">Re-checks on every edit. Target: <b>80–90+</b>. Click an issue to jump to the section. ' +
        'The <a href="resume-ats.php" target="_blank">ATS resume version</a> uses this data in an ATS-safe single-column layout.</p>' +
      '</div>' +
    '</div>' +
    '<div class="ats-issues" id="atsIssues"></div>';
  const editor = document.getElementById('editor');
  editor.parentNode.insertBefore(panel, editor);

  const CIRC = 2 * Math.PI * 52;
  document.getElementById('atsArc').style.strokeDasharray = CIRC;

  function render() {
    const { total, checks } = score(window._collectPortfolio());
    const scoreEl = document.getElementById('atsScore');
    const arc = document.getElementById('atsArc');
    const state = document.getElementById('atsState');
    scoreEl.textContent = total;
    arc.style.strokeDashoffset = CIRC * (1 - total / 100);
    const col = total >= 80 ? '#38e08c' : total >= 60 ? '#ffc447' : '#ff5468';
    arc.style.stroke = col;
    scoreEl.parentElement.style.color = col;
    state.textContent = total >= 90 ? 'EXCELLENT' : total >= 80 ? 'ATS READY' : total >= 60 ? 'NEEDS WORK' : 'AT RISK';
    state.style.color = col;

    const issues = checks.filter(ch => ch.got < ch.max)
      .sort((a, b) => (b.max - b.got) - (a.max - a.got));
    const box = document.getElementById('atsIssues');
    box.innerHTML = issues.length
      ? issues.map(ch =>
          '<div class="ats-issue" data-sec="' + ch.secId + '">' +
          '<span class="ats-pts">−' + (Math.round((ch.max - ch.got) * 10) / 10) + ' pts</span>' +
          '<span class="ats-sec">[' + ch.sec + ']</span> ' +
          '<span class="ats-msg"></span></div>')
        .join('')
      : '<div class="ats-perfect">✔ No deductions — this resume data is fully ATS-optimized.</div>';
    // set messages via textContent (issue text may contain user data)
    box.querySelectorAll('.ats-issue').forEach((elm, i) => {
      elm.querySelector('.ats-msg').textContent = issues[i].msg;
      elm.addEventListener('click', () => {
        const sec = document.getElementById(issues[i].secId);
        if (sec) { sec.classList.remove('closed'); sec.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
      });
    });
  }

  let t;
  const requestRender = () => { clearTimeout(t); t = setTimeout(render, 350); };
  editor.addEventListener('input', requestRender);
  editor.addEventListener('click', e => { if (e.target.closest('.btn-mini')) requestRender(); });
  render();
})();
