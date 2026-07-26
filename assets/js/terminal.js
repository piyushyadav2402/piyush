// ===== interactive terminal =====
(() => {
  const out = document.getElementById('termOut');
  const input = document.getElementById('termInput');
  const body = document.getElementById('termBody');
  const history = [];
  let hIdx = -1;

  const esc = s => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  const print = (html, cls) => {
    const d = document.createElement('div');
    if (cls) d.className = cls;
    d.innerHTML = html;
    out.appendChild(d);
    body.scrollTop = body.scrollHeight;
  };

  // content comes from data/portfolio.json (injected by index.php as window.PORTFOLIO)
  const P = window.PORTFOLIO || {};
  const FILES = {
    'about.txt': (P.profile ? P.profile.summary.join('\n\n') : 'about unavailable'),
    'contact.txt': P.contact ?
      'email    : ' + P.contact.email + '\nphone    : ' + P.contact.phoneDisplay +
      '\nlinkedin : ' + P.contact.linkedin.replace(/^https?:\/\//, '') + '\nlocation : ' + P.contact.location : '',
    'skills.txt': (P.skills || []).map(g =>
      g.title + '\n' + g.items.map(i => '  - ' + i.label + ' [' + i.level + '%]').join('\n')).join('\n'),
    'experience.txt': (P.experience || []).map(x =>
      x.org + ' (' + x.period + ')\n' + x.role + '\n' + x.points.map(p => ' - ' + p).join('\n')).join('\n\n'),
    'projects.txt': (P.projects || []).map((p, i) =>
      (i + 1) + '. ' + p.title + '\n   ' + p.desc + '\n   tags: ' + p.tags.join(' | ')).join('\n'),
    'education.txt': (P.education || []).map(x => ' - ' + x).join('\n') +
      '\nLanguages: ' + (P.languages || []).join(' | ') + '\nInterests: ' + (P.interests || []).join(' | '),
    'aws-architecture.txt':
      '                      PRODUCTION AWS ARCHITECTURE\n' +
      '\n' +
      '  [ Users ] --> [ Cloudflare ] --------------> [ ELB ]\n' +
      '                 DNS|WAF|DDoS|CDN                 |\n' +
      '  +-----------------------------------------------+-------------+\n' +
      '  |  VPC 10.0.0.0/16                       (Auto Scaling group) |\n' +
      '  |   +--------------------+    +--------------------+          |\n' +
      '  |   | public subnet AZ-a |    | private subnet AZ-b|          |\n' +
      '  |   |  [EC2 web-01]      |    |  [EC2 web-03]      |          |\n' +
      '  |   |  [EC2 web-02]      |    |  [MySQL db-01]     |          |\n' +
      '  |   +--------------------+    +--------------------+          |\n' +
      '  |   Elastic IPs | Route Tables | VPC Peering | Certbot SSL    |\n' +
      '  +------------------------------+-------------------------------+\n' +
      '                                 | rsync + crontab (incremental)\n' +
      '                          [ S3 backup bucket ]',
    'proxy-architecture.txt':
      '            8 SERVERS BEHIND ONE STATIC IP (REVERSE PROXY)\n' +
      '\n' +
      '  [ Internet ] --> [ 203.0.113.10 ] --> [ Apache Reverse Proxy ]\n' +
      '                    ports 80/443         vhost per subdomain\n' +
      '                                                |\n' +
      '     +--------+--------+--------+---------------+\n' +
      '     |        |        |        |        |      |       ...\n' +
      '  [web-01] [web-02] [web-03] [mail-01] [db-01] [mon-01]\n' +
      '  .11:8081 .12:8082 .13:8083 .14:8084  .16:8086 .18:8088\n' +
      '\n' +
      '  - internal servers never exposed, only the proxy is public\n' +
      '  - central Certbot SSL + fail2ban on the proxy protects all 8\n' +
      '  - new server = 1 vhost + 1 DNS record, same IP',
    'resume.pdf': '[binary] — use the Download Resume button, or run: wget resume.pdf',
  };

  const CMDS = {
    help: () => print(
      '<span class="t-ice">Available commands:</span>\n' +
      '  <span class="t-green">whoami</span>       — who am I\n' +
      '  <span class="t-green">skills</span>       — technical skill set\n' +
      '  <span class="t-green">experience</span>   — work history\n' +
      '  <span class="t-green">projects</span>     — infrastructure projects\n' +
      '  <span class="t-green">education</span>    — education & certifications\n' +
      '  <span class="t-green">contact</span>      — how to reach me\n' +
      '  <span class="t-green">ls</span>           — list files\n' +
      '  <span class="t-green">cat</span> &lt;file&gt;   — read a file (try: cat about.txt)\n' +
      '  <span class="t-green">uname -a</span>     — system info\n' +
      '  <span class="t-green">uptime</span>       — how long I\'ve been running\n' +
      '  <span class="t-green">top</span>          — running processes\n' +
      '  <span class="t-green">ping</span> piyush  — check availability\n' +
      '  <span class="t-green">resume</span>       — print my FULL profile (everything on this page)\n' +
      '  <span class="t-green">aws</span>          — my production AWS architecture diagram\n' +
      '  <span class="t-green">proxy</span>        — 8 servers behind one static IP (reverse proxy)\n' +
      '  <span class="t-green">fail2ban</span>     — live jail status, banned IPs\n' +
      '  <span class="t-green">wget resume.pdf</span> — download my resume\n' +
      '  <span class="t-green">neofetch</span>     — system summary, sysadmin style\n' +
      '  <span class="t-mut">also try: pwd · df -h · free -h · ip a · top · sudo su · history · clear</span>'),
    whoami: () => print('<span class="t-cyan">' + esc(P.profile ? P.profile.name : 'Piyush Yadav') + '</span> — ' +
      esc(P.profile ? P.profile.roles.slice(0, 2).join(' & ') : '') + '\n' + esc(P.profile ? P.profile.tagline : '')),
    skills: () => print(esc(FILES['skills.txt'])),
    experience: () => print(esc(FILES['experience.txt'])),
    projects: () => print(esc(FILES['projects.txt'])),
    education: () => print(esc(FILES['education.txt'])),
    contact: () => print(esc(FILES['contact.txt'])),
    aws: () => print('<span class="t-cyan">' + esc(FILES['aws-architecture.txt']) + '</span>'),
    proxy: () => print('<span class="t-cyan">' + esc(FILES['proxy-architecture.txt']) + '</span>'),
    fail2ban: () => print(
      'Status for the jail: <span class="t-cyan">sshd</span>\n' +
      '|- Filter\n' +
      '|  |- Currently failed: 3\n' +
      '|  `- Total failed:     18,442\n' +
      '`- Actions\n' +
      '   |- Currently banned: 4\n' +
      '   |- Total banned:     1,207\n' +
      '   `- Banned IP list:   <span class="t-red">203.0.113.45 198.51.100.23 192.0.2.99 203.0.113.187</span>\n' +
      '<span class="t-mut">maxretry=5 · findtime=10m · bantime=1h — same rule protects this site\'s admin login</span>'),
    resume: () => {
      print('<span class="t-cyan">════════ PIYUSH YADAV — FULL PROFILE ════════</span>');
      print('<span class="t-green">── ABOUT ──</span>');        print(esc(FILES['about.txt']));
      print('<span class="t-green">── SKILLS ──</span>');       print(esc(FILES['skills.txt']));
      print('<span class="t-green">── EXPERIENCE ──</span>');   print(esc(FILES['experience.txt']));
      print('<span class="t-green">── PROJECTS ──</span>');     print(esc(FILES['projects.txt']));
      print('<span class="t-green">── EDUCATION ──</span>');    print(esc(FILES['education.txt']));
      print('<span class="t-green">── CONTACT ──</span>');      print(esc(FILES['contact.txt']));
      print('<span class="t-mut">Tip: wget resume.pdf downloads the PDF version.</span>');
    },
    ls: () => print('<span class="t-cyan">about.txt  skills.txt  experience.txt  projects.txt  education.txt  contact.txt  aws-architecture.txt  proxy-architecture.txt</span>  <span class="t-green">resume.pdf</span>'),
    uptime: () => {
      const days = Math.floor((Date.now() - new Date('2023-09-01').getTime()) / 86400000);
      print(' up ' + days + ' days (since Sep 2023), 1 user, load average: 0.42, 0.38, 0.35 — <span class="t-green">still no unplanned downtime worth mentioning</span>');
    },
    top: () => print(
      '<span class="t-mut">  PID USER   %CPU %MEM COMMAND</span>\n' +
      '    1 root    0.7  1.2 /sbin/init\n' +
      '  101 piyush 24.3  8.1 aws-infrastructure\n' +
      '  102 piyush 18.9  6.4 linux-administration\n' +
      '  103 piyush 12.2  4.0 apache2 -k start\n' +
      '  104 piyush  9.8  3.5 mysqld\n' +
      '  105 piyush  8.4  2.2 rsync-backup.sh\n' +
      '  106 piyush  6.1  1.8 certbot renew\n' +
      '  107 piyush  4.9  1.1 cloudflare-tunnel\n' +
      '  999 piyush  0.1  0.4 cricket --weekend'),
    clear: () => { out.innerHTML = ''; },
    pwd: () => print('/home/visitor'),
    cd: () => {},
    date: () => print(new Date().toString()),
    hostname: () => print('piyush-yadav'),
    'df': () => print(
      '<span class="t-mut">Filesystem      Size  Used Avail Use% Mounted on</span>\n' +
      '/dev/xvda1       80G   34G   46G  43% /\n' +
      '/dev/xvdb1      500G  212G  288G  43% /var/backups\n' +
      's3fs            8.0E  1.2T  8.0E   1% /mnt/s3'),
    free: () => print(
      '<span class="t-mut">               total        used        free      available</span>\n' +
      'Mem:            16Gi       6.2Gi       4.1Gi       9.8Gi\n' +
      'Swap:          4.0Gi       0.0Gi       4.0Gi'),
    ip: () => print(
      '1: lo: &lt;LOOPBACK,UP&gt; inet 127.0.0.1/8\n' +
      '2: eth0: &lt;BROADCAST,MULTICAST,UP&gt; inet 10.0.1.42/24  <span class="t-mut"># private VPC subnet</span>\n' +
      '3: docker0: &lt;BROADCAST,MULTICAST,UP&gt; inet 172.17.0.1/16'),
    ifconfig: () => CMDS.ip(),
    neofetch: () => print(
      '<span class="t-cyan">        .--.      </span> <span class="t-green">visitor</span>@<span class="t-green">piyush-yadav</span>\n' +
      '<span class="t-cyan">       |o_o |     </span> -----------------\n' +
      '<span class="t-cyan">       |:_/ |     </span> <span class="t-ice">OS:</span> Ubuntu 24.04 LTS x86_64\n' +
      '<span class="t-cyan">      //   \\ \\    </span> <span class="t-ice">Host:</span> AWS EC2 t3.medium\n' +
      '<span class="t-cyan">     (|     | )   </span> <span class="t-ice">Uptime:</span> since Sep 2023\n' +
      '<span class="t-cyan">    /\'\\_   _/`\\   </span> <span class="t-ice">Shell:</span> bash 5.2 · <span class="t-ice">WM:</span> tmux\n' +
      '<span class="t-cyan">    \\___)=(___/   </span> <span class="t-ice">Admin:</span> Piyush Yadav — piyushyadav2497@gmail.com'),
    history: () => print(history.map((h, i) => ' ' + (i + 1) + '  ' + esc(h)).join('\n') || ' (empty)'),
    sudo: () => print('<span class="t-red">visitor is not in the sudoers file. This incident will be reported.</span> <span class="t-mut">(to piyushyadav2497@gmail.com — feel free to follow up 😄)</span>'),
    exit: () => print('<span class="t-mut">logout\nConnection to piyush-yadav closed. (just kidding — scroll on!)</span>'),
  };

  function run(raw) {
    const line = raw.trim();
    print('<span class="term-prompt">visitor@piyush-yadav:~$</span> ' + esc(raw));
    if (!line) return;
    history.push(line); hIdx = history.length;

    const [cmd, ...args] = line.split(/\s+/);
    const arg = args.join(' ');

    if (cmd === 'cat') {
      if (FILES[arg]) print(esc(FILES[arg]));
      else print('cat: ' + esc(arg || '') + ': No such file or directory', 't-red');
    } else if (cmd === 'ping') {
      let n = 0;
      const iv = setInterval(() => {
        n++;
        print('64 bytes from piyush-yadav (127.0.0.1): icmp_seq=' + n + ' ttl=64 time=0.0' + (2 + Math.floor(Math.random() * 8)) + ' ms', 't-green');
        if (n >= 4) {
          clearInterval(iv);
          print('--- 4 packets transmitted, 4 received, <span class="t-green">0% packet loss</span> — always reachable at piyushyadav2497@gmail.com');
        }
      }, 350);
    } else if (cmd === 'wget' || (cmd === 'curl' && arg.includes('resume'))) {
      print('Resolving piyush-yadav... done.\nSaving to: ‘Piyush-Yadav-Resume.pdf’ <span class="t-green">100%[===================&gt;]</span> done.');
      const a = document.createElement('a');
      a.href = 'resume.pdf'; a.download = 'Piyush-Yadav-Resume.pdf'; a.click();
    } else if (cmd === 'uname') {
      print('Linux piyush-yadav 6.8.0-aws #1 SMP x86_64 GNU/Linux — <span class="t-mut">powered by Ubuntu, RHEL &amp; strong coffee</span>');
    } else if (cmd === 'echo') {
      print(esc(arg));
    } else if (CMDS[cmd]) {
      CMDS[cmd]();
    } else {
      print(esc(cmd) + ': command not found — try <span class="t-green">help</span>', 't-mut');
    }
  }

  input.addEventListener('keydown', e => {
    if (e.key === 'Enter') { run(input.value); input.value = ''; }
    else if (e.key === 'ArrowUp') { if (hIdx > 0) { hIdx--; input.value = history[hIdx]; } e.preventDefault(); }
    else if (e.key === 'ArrowDown') {
      if (hIdx < history.length - 1) { hIdx++; input.value = history[hIdx]; } else { hIdx = history.length; input.value = ''; }
      e.preventDefault();
    } else if (e.key === 'l' && e.ctrlKey) { out.innerHTML = ''; e.preventDefault(); }
  });
  body.addEventListener('click', () => input.focus());

  // greeting
  print('<span class="t-green">Welcome to piyush-yadav — Ubuntu 24.04 LTS (virtual visitor shell)</span>');
  print('<span class="t-mut">Last login: ' + new Date().toUTCString() + ' from your browser</span>');
  print('Type <span class="t-green">help</span> to see what you can do.\n');
})();
