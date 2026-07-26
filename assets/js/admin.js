// ===== admin editor: builds a structured form from window.PORTFOLIO, serializes on save =====
(() => {
  const D = window.PORTFOLIO;
  const root = document.getElementById('editor');

  // ---- tiny DOM helpers ----
  const el = (tag, attrs = {}, ...kids) => {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (k === 'class') n.className = v;
      else if (k.startsWith('on')) n.addEventListener(k.slice(2), v);
      else n.setAttribute(k, v);
    }
    kids.flat().forEach(k => n.append(k));
    return n;
  };
  const input = (val, cls = 'grow', ph = '') =>
    el('input', { type: 'text', class: cls, value: val ?? '', placeholder: ph });
  const num = (val) => el('input', { type: 'number', class: 'w-sm', min: 0, max: 100, value: val ?? 0 });
  const ta = (val, rows = 3) => {
    const t = el('textarea', { rows });
    t.value = val ?? '';
    return t;
  };
  const delBtn = (fn) => el('button', { type: 'button', class: 'btn-mini btn-del', onclick: fn }, '✕');
  const addBtn = (label, fn) => el('button', { type: 'button', class: 'btn-mini', onclick: fn }, '+ ' + label);
  const section = (id, title, hint, ...kids) => {
    const s = el('div', { class: 'card ed-section', id },
      el('h3', { onclick: e => s.classList.toggle('closed') }, title),
      el('div', { class: 'ed-body' }, el('p', { class: 'ed-hint' }, hint), ...kids));
    return s;
  };
  // a list container whose rows can be re-serialized in order
  const listBox = () => el('div', {});

  // =============== PROFILE ===============
  const fName = input(D.profile.name);
  const fTagline = input(D.profile.tagline);
  const fRoles = ta(D.profile.roles.join('\n'), 5);
  const fSummary = ta(D.profile.summary.join('\n\n'), 6);
  root.append(section('sec-profile', '👤 Profile & Hero', 'Name, typing-animation roles (one per line), tagline, and the two About paragraphs (separate paragraphs with a blank line).',
    el('label', {}, 'Full name'), fName,
    el('label', {}, 'Hero tagline'), fTagline,
    el('label', {}, 'Rotating roles — one per line'), fRoles,
    el('label', {}, 'About paragraphs — blank line between paragraphs'), fSummary));

  // =============== STATS ===============
  const statsBox = listBox();
  const statRow = (s = { value: '', label: '' }) => {
    const r = el('div', { class: 'ed-row' },
      input(s.value, 'w-sm', '2.5'), input(s.label, 'grow', 'Label'));
    r.append(delBtn(() => r.remove()));
    statsBox.append(r);
  };
  D.stats.forEach(statRow);
  root.append(section('sec-stats', '📊 Hero Stats', 'The counters under the hero ("2.5+ Years Experience" …). Value shows with a "+" after it.',
    statsBox, addBtn('stat', () => statRow())));

  // =============== FACTS ===============
  const factsBox = listBox();
  const factRow = (f = { key: '', value: '' }) => {
    const r = el('div', { class: 'ed-row' },
      input(f.key, 'w-md', 'Location'), input(f.value, 'grow', 'Value'));
    r.append(delBtn(() => r.remove()));
    factsBox.append(r);
  };
  D.facts.forEach(factRow);
  root.append(section('sec-facts', '📌 About Facts', 'The key/value list in the About section (Location, Role, Company …).',
    factsBox, addBtn('fact', () => factRow())));

  // =============== SKILLS ===============
  const skillsBox = listBox();
  const skillGroup = (g = { title: '', items: [] }) => {
    const itemsBox = listBox();
    const itemRow = (it = { label: '', level: 80 }) => {
      const r = el('div', { class: 'ed-row' }, input(it.label, 'grow', 'Skill'), num(it.level));
      r.append(delBtn(() => r.remove()));
      itemsBox.append(r);
    };
    g.items.forEach(itemRow);
    const titleInput = input(g.title, 'grow', '☁️ Group title');
    const block = el('div', { class: 'ed-block', 'data-kind': 'skillgroup' },
      el('div', { class: 'ed-block-head' }, titleInput,
        delBtn(() => block.remove())),
      el('label', {}, 'Skills in this group — bar level 0–100'),
      itemsBox, addBtn('skill', () => itemRow()));
    block._get = () => ({
      title: titleInput.value,
      items: [...itemsBox.children].map(r => ({ label: r.children[0].value, level: +r.children[1].value })),
    });
    skillsBox.append(block);
  };
  D.skills.forEach(skillGroup);
  root.append(section('sec-skills', '🛠 Skills', 'Skill cards with animated bars. Each group is one card.',
    skillsBox, addBtn('group', () => skillGroup())));

  // =============== EXPERIENCE ===============
  const expBox = listBox();
  const expBlock = (x = { role: '', period: '', org: '', points: [] }) => {
    const fRole = input(x.role, 'grow', 'Job title');
    const fPeriod = input(x.period, 'w-md', 'Sep 2023 — Present');
    const fOrg = input(x.org, 'grow', 'Company — City');
    const fPoints = ta(x.points.join('\n'), 6);
    const block = el('div', { class: 'ed-block', 'data-kind': 'exp' },
      el('div', { class: 'ed-block-head' }, fRole, fPeriod, delBtn(() => block.remove())),
      el('label', {}, 'Company / location'), fOrg,
      el('label', {}, 'Bullet points — one per line'), fPoints);
    block._get = () => ({
      role: fRole.value, period: fPeriod.value, org: fOrg.value,
      points: fPoints.value.split('\n').map(s => s.trim()).filter(Boolean),
    });
    expBox.append(block);
  };
  D.experience.forEach(expBlock);
  root.append(section('sec-exp', '💼 Experience', 'Timeline entries. Add a block per job.',
    expBox, addBtn('job', () => expBlock())));

  // =============== PROJECTS ===============
  const projBox = listBox();
  const projBlock = (p = { icon: '🚀', title: '', desc: '', tags: [] }) => {
    const fIcon = input(p.icon, 'w-sm', '🚀');
    const fTitle = input(p.title, 'grow', 'Project title');
    const fDesc = ta(p.desc, 3);
    const fTags = input(p.tags.join(', '), 'grow', 'AWS, EC2, ELB');
    const block = el('div', { class: 'ed-block', 'data-kind': 'proj' },
      el('div', { class: 'ed-block-head' }, fIcon, fTitle, delBtn(() => block.remove())),
      el('label', {}, 'Description'), fDesc,
      el('label', {}, 'Tags — comma separated'), fTags);
    block._get = () => ({
      icon: fIcon.value, title: fTitle.value, desc: fDesc.value,
      tags: fTags.value.split(',').map(s => s.trim()).filter(Boolean),
    });
    projBox.append(block);
  };
  D.projects.forEach(projBlock);
  root.append(section('sec-proj', '🚀 Projects', 'Project cards shown in the grid (and in the terminal `projects` command).',
    projBox, addBtn('project', () => projBlock())));

  // =============== EDUCATION / EXTRAS ===============
  const fEdu = ta(D.education.join('\n'), 4);
  const fLang = input(D.languages.join(', '));
  const fInt = input(D.interests.join(', '));
  root.append(section('sec-edu', '🎓 Education & Extras', 'Education lines (one per line), languages and interests (comma separated).',
    el('label', {}, 'Education — one per line'), fEdu,
    el('label', {}, 'Languages'), fLang,
    el('label', {}, 'Interests'), fInt));

  // =============== CONTACT ===============
  const fEmail = input(D.contact.email);
  const fPhone = input(D.contact.phone, 'grow', '+919990349960');
  const fPhoneDisp = input(D.contact.phoneDisplay, 'grow', '+91 99903 49960');
  const fLi = input(D.contact.linkedin);
  const fLiLabel = input(D.contact.linkedinLabel);
  const fLoc = input(D.contact.location);
  root.append(section('sec-contact', '📡 Contact', 'Contact cards and the terminal `contact` command.',
    el('label', {}, 'Email'), fEmail,
    el('label', {}, 'Phone — dial format (tel: link)'), fPhone,
    el('label', {}, 'Phone — display format'), fPhoneDisp,
    el('label', {}, 'LinkedIn URL'), fLi,
    el('label', {}, 'LinkedIn display label'), fLiLabel,
    el('label', {}, 'Location'), fLoc));

  // =============== SERIALIZE & SAVE ===============
  const collect = () => ({
      profile: {
        name: fName.value.trim(),
        roles: fRoles.value.split('\n').map(s => s.trim()).filter(Boolean),
        tagline: fTagline.value.trim(),
        summary: fSummary.value.split(/\n\s*\n/).map(s => s.trim()).filter(Boolean),
      },
      stats: [...statsBox.children].map(r => ({ value: r.children[0].value.trim(), label: r.children[1].value.trim() }))
        .filter(s => s.value !== '' && s.label !== ''),
      facts: [...factsBox.children].map(r => ({ key: r.children[0].value.trim(), value: r.children[1].value.trim() }))
        .filter(f => f.key !== ''),
      skills: [...skillsBox.children].map(b => b._get()).filter(g => g.title !== ''),
      experience: [...expBox.children].map(b => b._get()).filter(x => x.role !== ''),
      projects: [...projBox.children].map(b => b._get()).filter(p => p.title !== ''),
      education: fEdu.value.split('\n').map(s => s.trim()).filter(Boolean),
      languages: fLang.value.split(',').map(s => s.trim()).filter(Boolean),
      interests: fInt.value.split(',').map(s => s.trim()).filter(Boolean),
      contact: {
        email: fEmail.value.trim(), phone: fPhone.value.trim(), phoneDisplay: fPhoneDisp.value.trim(),
        linkedin: fLi.value.trim(), linkedinLabel: fLiLabel.value.trim(), location: fLoc.value.trim(),
      },
  });
  window._collectPortfolio = collect; // used by the live ATS scorer (ats.js)

  document.getElementById('saveForm').addEventListener('submit', () => {
    document.getElementById('saveData').value = JSON.stringify(collect());
  });
})();
