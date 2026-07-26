<?php
// portfolio content lives in data/portfolio.json — edit it via admin.php
$D = json_decode(file_get_contents(__DIR__ . '/data/portfolio.json'), true);
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$nameParts = explode(' ', trim($D['profile']['name']), 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($D['profile']['name']) ?> | System Administrator &amp; Cloud Architect</title>
<meta name="description" content="Portfolio of <?= e($D['profile']['name']) ?> — <?= e($D['profile']['tagline']) ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🖥️</text></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=4">
</head>
<body>

<canvas id="bgCanvas" aria-hidden="true"></canvas>

<!-- ===== NAV ===== -->
<nav class="nav" id="nav">
  <div class="nav-inner">
    <a href="#home" class="nav-logo"><span class="prompt-sign">root@piyush</span><span class="blink">_</span></a>
    <button class="nav-toggle" id="navToggle" aria-label="Menu"><span></span><span></span><span></span></button>
    <ul class="nav-links" id="navLinks">
      <li><a href="#home">~/home</a></li>
      <li><a href="#about">~/about</a></li>
      <li><a href="#skills">~/skills</a></li>
      <li><a href="#experience">~/experience</a></li>
      <li><a href="#projects">~/projects</a></li>
      <li><a href="#architecture">~/aws</a></li>
      <li><a href="#proxy">~/proxy</a></li>
      <li><a href="#security">~/security</a></li>
      <li><a href="#datacenter">~/datacenter</a></li>
      <li><a href="#terminal">~/terminal</a></li>
      <li><a href="#contact">~/contact</a></li>
    </ul>
  </div>
</nav>

<!-- ===== HERO ===== -->
<header class="hero" id="home">
  <div class="rack-bg" aria-hidden="true"><div class="rack-lights" id="rackLights"></div></div>
  <div class="hero-content">
    <p class="hero-kicker">$ whoami</p>
    <h1 class="hero-name"><?= e(strtoupper($nameParts[0])) ?> <span class="accent"><?= e(strtoupper($nameParts[1] ?? '')) ?></span></h1>
    <p class="hero-role"><span id="typedRole"></span><span class="blink">▌</span></p>
    <p class="hero-tag"><?= e($D['profile']['tagline']) ?></p>
    <div class="hero-cta">
      <a href="#datacenter" class="btn btn-primary">Enter the Data Center</a>
      <a href="resume.pdf" class="btn btn-ghost" download="Piyush-Yadav-Resume.pdf">Download Resume</a>
    </div>
    <div class="hero-stats">
      <?php foreach ($D['stats'] as $s): ?>
      <div class="stat"><span class="stat-num" data-count="<?= e($s['value']) ?>">0</span><span class="stat-label"><?= e($s['label']) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
  <a href="#about" class="scroll-hint" aria-label="Scroll down">▼</a>
</header>

<main>

<!-- ===== ABOUT ===== -->
<section class="section" id="about">
  <h2 class="section-title"><span class="cmd">$ cat</span> about.txt</h2>
  <div class="about-grid">
    <div class="about-text card">
      <?php foreach ($D['profile']['summary'] as $p): ?>
      <p><?= e($p) ?></p>
      <?php endforeach; ?>
      <ul class="about-facts">
        <?php foreach ($D['facts'] as $f): ?>
        <li><span class="fact-key"><?= e($f['key']) ?></span> <?= e($f['value']) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="card code-card">
      <div class="code-titlebar"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span><span class="code-file">infra.yaml</span></div>
<pre><code><span class="c"># production stack I run daily</span>
<span class="k">cloud:</span>
  provider: <span class="s">AWS</span>
  services: [<span class="s">EC2</span>, <span class="s">S3</span>, <span class="s">VPC</span>, <span class="s">Route53</span>, <span class="s">ELB</span>, <span class="s">AutoScaling</span>]
<span class="k">os:</span>
  linux: [<span class="s">Ubuntu</span>, <span class="s">RHEL</span>]
<span class="k">stack:</span>
  web: <span class="s">Apache</span>
  db: <span class="s">MySQL</span>
  panels: [<span class="s">cPanel/WHM</span>, <span class="s">CyberPanel</span>]
<span class="k">automation:</span>
  - <span class="s">bash + crontab</span>
  - <span class="s">rsync incremental backups</span>
<span class="k">security:</span>
  - <span class="s">Certbot SSL</span>
  - <span class="s">Cloudflare WAF / DNS</span>
  - <span class="s">SPF · DKIM · DMARC</span>
<span class="k">uptime_target:</span> <span class="s">"24/7"</span></code></pre>
    </div>
  </div>
</section>

<!-- ===== SKILLS ===== -->
<section class="section" id="skills">
  <h2 class="section-title"><span class="cmd">$ ls -la</span> /skills</h2>
  <div class="skills-grid">
    <?php foreach ($D['skills'] as $g): ?>
    <div class="card skill-card">
      <h3><?= e($g['title']) ?></h3>
      <?php foreach ($g['items'] as $it): ?>
      <div class="skill-bar" data-level="<?= (int)$it['level'] ?>"><span><?= e($it['label']) ?></span><div class="bar"><div class="fill"></div></div></div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ===== EXPERIENCE ===== -->
<section class="section" id="experience">
  <h2 class="section-title"><span class="cmd">$ journalctl</span> --unit=career</h2>
  <div class="timeline">
    <?php foreach ($D['experience'] as $x): ?>
    <div class="tl-item">
      <div class="tl-dot"></div>
      <div class="card tl-card">
        <div class="tl-head">
          <h3><?= e($x['role']) ?></h3>
          <span class="tl-badge"><?= e($x['period']) ?></span>
        </div>
        <p class="tl-org"><?= e($x['org']) ?></p>
        <ul class="tl-list">
          <?php foreach ($x['points'] as $pt): ?>
          <li><?= e($pt) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ===== PROJECTS ===== -->
<section class="section" id="projects">
  <h2 class="section-title"><span class="cmd">$ ls</span> /projects</h2>
  <div class="projects-grid">
    <?php foreach ($D['projects'] as $p): ?>
    <article class="card project-card">
      <div class="project-icon"><?= e($p['icon']) ?></div>
      <h3><?= e($p['title']) ?></h3>
      <p><?= e($p['desc']) ?></p>
      <div class="tags"><?php foreach ($p['tags'] as $t): ?><span><?= e($t) ?></span><?php endforeach; ?></div>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<!-- ===== AWS ARCHITECTURE ===== -->
<section class="section section-wide" id="architecture">
  <h2 class="section-title"><span class="cmd">$ terraform graph</span> aws-production <span class="live-pill"><span class="live-dot"></span>TRAFFIC</span></h2>
  <p class="section-sub">The production AWS architecture I design and run — watch requests travel from users through
  Cloudflare, Route 53 and the load balancer into the Auto Scaling VPC, with rsync backups flowing to S3.</p>
  <div class="card aws-card">
    <svg class="aws-svg" viewBox="0 0 1000 600" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="AWS architecture diagram">
      <defs>
        <marker id="arr" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
          <path d="M0,0 L10,5 L0,10 z" fill="#2f7bff"/>
        </marker>
      </defs>

      <!-- connectors -->
      <path id="pUsers" d="M150,250 L198,250" class="aline"/>
      <path id="pCf"    d="M390,250 L448,250" class="aline"/>
      <path id="pElb"   d="M610,250 L688,250" class="aline"/>
      <path id="pS3"    d="M835,470 L835,515 L682,515" class="aline adash"/>
      <path id="pSsl"   d="M390,487 L525,295" class="aline adash"/>

      <!-- flow boxes: Cloudflare fronts DNS directly — no Route 53 hop -->
      <g class="ab-g"><rect x="20"  y="215" width="130" height="70" rx="9" class="ab"/>
        <text x="85"  y="243" class="at">🌍 Users</text><text x="85" y="266" class="as">global traffic</text></g>
      <g class="ab-g"><rect x="200" y="215" width="190" height="70" rx="9" class="ab"/>
        <text x="295" y="243" class="at">☁️ Cloudflare</text><text x="295" y="266" class="as">DNS · WAF · DDoS · CDN cache</text></g>
      <g class="ab-g"><rect x="450" y="215" width="160" height="70" rx="9" class="ab"/>
        <text x="530" y="243" class="at">ELB</text><text x="530" y="266" class="as">load balancer · health checks</text></g>

      <!-- VPC -->
      <rect x="690" y="30" width="290" height="440" rx="12" class="ab ab-vpc"/>
      <text x="835" y="56" class="at t-vpc">AWS VPC — 10.0.0.0/16</text>

      <rect x="705" y="70" width="260" height="150" rx="8" class="az"/>
      <text x="835" y="92" class="as">public subnet — AZ ap-south-1a</text>
      <rect x="718" y="105" width="110" height="44" rx="6" class="ab ab-ec2"/>
      <text x="773" y="124" class="at t-sm">EC2 web-01</text><text x="773" y="140" class="as t-xs">Ubuntu · Apache</text>
      <rect x="843" y="105" width="110" height="44" rx="6" class="ab ab-ec2"/>
      <text x="898" y="124" class="at t-sm">EC2 web-02</text><text x="898" y="140" class="as t-xs">Ubuntu · Apache</text>
      <text x="835" y="192" class="as t-xs">auto-scaled on demand ⇆</text>

      <rect x="705" y="240" width="260" height="150" rx="8" class="az"/>
      <text x="835" y="262" class="as">private subnet — AZ ap-south-1b</text>
      <rect x="718" y="275" width="110" height="44" rx="6" class="ab ab-ec2"/>
      <text x="773" y="294" class="at t-sm">EC2 web-03</text><text x="773" y="310" class="as t-xs">RHEL · Apache</text>
      <rect x="843" y="275" width="110" height="44" rx="6" class="ab ab-db"/>
      <text x="898" y="294" class="at t-sm">MySQL db-01</text><text x="898" y="310" class="as t-xs">InnoDB · 3306</text>
      <text x="835" y="362" class="as t-xs">reachable only via VPC routing</text>

      <text x="835" y="425" class="as">Auto Scaling · Elastic IPs · Route Tables</text>
      <text x="835" y="447" class="as">VPC Peering · Security Groups</text>

      <!-- S3 + SSL -->
      <g class="ab-g"><rect x="520" y="480" width="160" height="70" rx="9" class="ab ab-s3"/>
        <text x="600" y="508" class="at">S3 Backups</text><text x="600" y="531" class="as">rsync · crontab · incremental</text></g>
      <g class="ab-g"><rect x="170" y="480" width="220" height="70" rx="9" class="ab"/>
        <text x="280" y="508" class="at">🔒 Certbot SSL</text><text x="280" y="531" class="as">HTTPS on every endpoint</text></g>

      <!-- animated packets -->
      <circle r="4" class="pkt"><animateMotion dur="1.6s" repeatCount="indefinite"><mpath href="#pUsers"/></animateMotion></circle>
      <circle r="4" class="pkt"><animateMotion dur="1.6s" begin="0.5s" repeatCount="indefinite"><mpath href="#pCf"/></animateMotion></circle>
      <circle r="4" class="pkt"><animateMotion dur="1.6s" begin="1s" repeatCount="indefinite"><mpath href="#pElb"/></animateMotion></circle>
      <circle r="4" class="pkt pkt-bak"><animateMotion dur="3.2s" repeatCount="indefinite"><mpath href="#pS3"/></animateMotion></circle>
      <circle r="3.4" class="pkt pkt-bak"><animateMotion dur="2.6s" begin="1s" repeatCount="indefinite"><mpath href="#pSsl"/></animateMotion></circle>
    </svg>
  </div>
</section>

<!-- ===== REVERSE PROXY ===== -->
<section class="section section-wide" id="proxy">
  <h2 class="section-title"><span class="cmd">$ apachectl -S</span> reverse-proxy <span class="live-pill"><span class="live-dot"></span>ROUTING</span></h2>
  <p class="section-sub">A real project: 8 in-house servers published through <b>one static IP</b>. The reverse proxy
  reads the Host header of every request and routes it to the right internal machine — one public address,
  eight services, centralized SSL and access control.</p>

  <div class="proxy-grid">
    <div class="card aws-card">
      <svg class="aws-svg" viewBox="0 0 1000 560" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Reverse proxy architecture diagram">
        <!-- connectors -->
        <path id="xNet" d="M160,280 L218,280" class="aline"/>
        <path id="xIp"  d="M400,280 L448,280" class="aline"/>
        <path id="xS1" d="M640,255 C 680,120 690,80 718,68"  class="aline athin"/>
        <path id="xS2" d="M640,265 C 680,190 690,150 718,133" class="aline athin"/>
        <path id="xS3" d="M640,275 C 680,240 690,215 718,198" class="aline athin"/>
        <path id="xS4" d="M640,285 L718,263" class="aline athin"/>
        <path id="xS5" d="M640,295 L718,328" class="aline athin"/>
        <path id="xS6" d="M640,305 C 680,330 690,370 718,393" class="aline athin"/>
        <path id="xS7" d="M640,315 C 680,390 690,435 718,458" class="aline athin"/>
        <path id="xS8" d="M640,325 C 680,450 690,500 718,523" class="aline athin"/>

        <!-- internet -->
        <g class="ab-g"><rect x="20" y="240" width="140" height="80" rx="9" class="ab"/>
          <text x="90" y="272" class="at">🌐 Internet</text><text x="90" y="296" class="as">all client requests</text></g>

        <!-- static ip -->
        <g class="ab-g"><rect x="220" y="240" width="180" height="80" rx="9" class="ab ab-ip"/>
          <text x="310" y="266" class="at">One Static IP</text>
          <text x="310" y="286" class="as t-ipaddr">203.0.113.10</text>
          <text x="310" y="304" class="as">ports 80 / 443 only</text></g>

        <!-- proxy -->
        <g class="ab-g"><rect x="450" y="225" width="190" height="120" rx="10" class="ab ab-proxy"/>
          <text x="545" y="255" class="at">⚡ Reverse Proxy</text>
          <text x="545" y="277" class="as">Apache · mod_proxy</text>
          <text x="545" y="295" class="as">vhost per subdomain</text>
          <text x="545" y="313" class="as">SSL termination · fail2ban</text>
          <text x="545" y="331" class="as">routes by Host header</text></g>

        <!-- 8 backends -->
        <?php
        $backends = [
          ['web-01', '192.168.1.11:8081', 'WordPress sites'],
          ['web-02', '192.168.1.12:8082', 'CodeIgniter apps'],
          ['web-03', '192.168.1.13:8083', 'company intranet'],
          ['mail-01', '192.168.1.14:8084', 'webmail'],
          ['file-01', '192.168.1.15:8085', 'file sharing'],
          ['db-01',  '192.168.1.16:8086', 'MySQL admin'],
          ['bak-01', '192.168.1.17:8087', 'backup console'],
          ['mon-01', '192.168.1.18:8088', 'monitoring'],
        ];
        foreach ($backends as $i => $b):
          $y = 40 + $i * 65; ?>
        <g class="ab-g"><rect x="720" y="<?= $y ?>" width="250" height="52" rx="7" class="ab ab-ec2"/>
          <text x="790" y="<?= $y + 22 ?>" class="at t-sm"><?= $b[0] ?></text>
          <text x="790" y="<?= $y + 40 ?>" class="as t-xs"><?= $b[1] ?></text>
          <text x="905" y="<?= $y + 31 ?>" class="as t-xs"><?= $b[2] ?></text></g>
        <?php endforeach; ?>

        <!-- packets -->
        <circle r="4" class="pkt"><animateMotion dur="1.4s" repeatCount="indefinite"><mpath href="#xNet"/></animateMotion></circle>
        <circle r="4" class="pkt"><animateMotion dur="1.4s" begin=".5s" repeatCount="indefinite"><mpath href="#xIp"/></animateMotion></circle>
        <circle r="3" class="pkt"><animateMotion dur="1.8s" begin=".2s" repeatCount="indefinite"><mpath href="#xS1"/></animateMotion></circle>
        <circle r="3" class="pkt"><animateMotion dur="2.1s" begin=".9s" repeatCount="indefinite"><mpath href="#xS3"/></animateMotion></circle>
        <circle r="3" class="pkt"><animateMotion dur="1.6s" begin=".4s" repeatCount="indefinite"><mpath href="#xS4"/></animateMotion></circle>
        <circle r="3" class="pkt"><animateMotion dur="2s"   begin="1.2s" repeatCount="indefinite"><mpath href="#xS6"/></animateMotion></circle>
        <circle r="3" class="pkt"><animateMotion dur="2.3s" begin=".7s" repeatCount="indefinite"><mpath href="#xS8"/></animateMotion></circle>
      </svg>
    </div>

    <div class="card code-card">
      <div class="code-titlebar"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span><span class="code-file">/etc/apache2/sites-available/wordpress.conf</span></div>
<pre><code><span class="c"># one vhost per service — all behind 203.0.113.10</span>
<span class="k">&lt;VirtualHost *:443&gt;</span>
    ServerName <span class="s">wp.company.com</span>
    SSLEngine on
    SSLCertificateFile <span class="s">/etc/letsencrypt/live/wp.company.com/fullchain.pem</span>
    SSLCertificateKeyFile <span class="s">/etc/letsencrypt/live/wp.company.com/privkey.pem</span>

    ProxyPreserveHost On
    ProxyPass        / <span class="s">http://192.168.1.11:8081/</span>
    ProxyPassReverse / <span class="s">http://192.168.1.11:8081/</span>
<span class="k">&lt;/VirtualHost&gt;</span>

<span class="c"># router: forward ONLY 80/443 to the proxy box</span>
<span class="c"># wp.company.com  → 192.168.1.11  (WordPress)</span>
<span class="c"># crm.company.com → 192.168.1.12  (CodeIgniter)</span>
<span class="c"># mail.company.com→ 192.168.1.14  (webmail)</span>
<span class="c"># …8 subdomains → 8 internal servers, 1 public IP</span></code></pre>
      <div class="proxy-points">
        <p>✔ Internal servers are <b>never exposed</b> — only the proxy has a public route.</p>
        <p>✔ SSL certificates renewed centrally with Certbot on the proxy.</p>
        <p>✔ fail2ban on the proxy bans brute-force attempts for all 8 services at once.</p>
        <p>✔ Adding server #9 = one new vhost + DNS record. No new IP needed.</p>
      </div>
    </div>
  </div>
</section>

<!-- ===== SECURITY / FAIL2BAN ===== -->
<section class="section section-wide" id="security">
  <h2 class="section-title"><span class="cmd">$ fail2ban-client status</span> sshd <span class="live-pill"><span class="live-dot"></span>WATCHING</span></h2>
  <p class="section-sub">How I protect servers in real time: fail2ban tails the auth log, counts failed password
  attempts per IP, and bans the attacker at the firewall after 5 strikes. Watch it happen live below —
  <b>this site's own admin login uses the same rule</b> (5 wrong passwords = 15-minute IP ban).</p>

  <div class="sec-grid">
    <div class="card noc-log">
      <h3 class="noc-title">LIVE — /var/log/auth.log <span class="chart-val"><span id="f2bCount">0</span> attempts blocked</span></h3>
      <div class="log-window" id="f2bLog"></div>
    </div>

    <div class="card">
      <h3 class="noc-title">🚫 BANNED IPs — iptables f2b-sshd chain</h3>
      <div id="f2bBans" class="ban-list"></div>
      <div class="code-titlebar" style="margin-top:16px"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span><span class="code-file">/etc/fail2ban/jail.local</span></div>
<pre class="jail-pre"><code><span class="k">[sshd]</span>
enabled  = <span class="s">true</span>
port     = <span class="s">ssh</span>
filter   = <span class="s">sshd</span>
logpath  = <span class="s">/var/log/auth.log</span>
maxretry = <span class="s">5</span>      <span class="c"># strikes before ban</span>
findtime = <span class="s">10m</span>    <span class="c"># window for strikes</span>
bantime  = <span class="s">1h</span>     <span class="c"># firewall ban duration</span>

<span class="k">[apache-auth]</span>
enabled  = <span class="s">true</span>
port     = <span class="s">http,https</span>
logpath  = <span class="s">/var/log/apache2/error.log</span></code></pre>
    </div>
  </div>
</section>

<!-- ===== DATA CENTER (LIVE) ===== -->
<section class="section section-wide" id="datacenter">
  <h2 class="section-title"><span class="cmd">$ watch -n1</span> noc-dashboard <span class="live-pill"><span class="live-dot"></span>LIVE</span></h2>
  <p class="section-sub">A live network-operations view. Host metrics below are served in real time by this very
  Apache/PHP server (<code>api/stats.php</code>) — the racks and traffic simulate a production floor.</p>

  <div class="noc-grid">
    <div class="card noc-host">
      <h3 class="noc-title">HOST — <span id="hostName">…</span></h3>
      <div class="host-rows">
        <div class="host-row"><span>OS</span><b id="hostOs">…</b></div>
        <div class="host-row"><span>Web Server</span><b id="hostServer">…</b></div>
        <div class="host-row"><span>PHP</span><b id="hostPhp">…</b></div>
        <div class="host-row"><span>Server Time</span><b id="hostTime">…</b></div>
        <div class="host-row"><span>Session Uptime</span><b id="hostUptime">…</b></div>
        <div class="host-row"><span>Disk C: Free</span><b id="hostDisk">…</b></div>
        <div class="host-row"><span>PHP Memory</span><b id="hostMem">…</b></div>
        <div class="host-row"><span>API Latency</span><b id="hostLatency">…</b></div>
      </div>
      <div class="svc-lights">
        <div class="svc"><span class="led led-on" id="ledHttp"></span>HTTP</div>
        <div class="svc"><span class="led led-on" id="ledPhp"></span>PHP</div>
        <div class="svc"><span class="led" id="ledMysql"></span>MySQL</div>
        <div class="svc"><span class="led led-on"></span>DNS</div>
      </div>
    </div>

    <div class="card noc-chart">
      <h3 class="noc-title">CPU LOAD <span class="chart-val" id="cpuVal">0%</span></h3>
      <canvas id="cpuChart" height="120"></canvas>
      <h3 class="noc-title" style="margin-top:14px">NETWORK I/O <span class="chart-val" id="netVal">0 Mbps</span></h3>
      <canvas id="netChart" height="120"></canvas>
    </div>

    <div class="card noc-racks">
      <h3 class="noc-title">RACK FLOOR — A1..A4</h3>
      <div class="racks" id="racks"></div>
      <div class="rack-legend">
        <span><span class="led led-on"></span> healthy</span>
        <span><span class="led led-warn"></span> busy</span>
        <span><span class="led led-err"></span> alert</span>
      </div>
    </div>

    <div class="card noc-log">
      <h3 class="noc-title">EVENT STREAM — /var/log/syslog</h3>
      <div class="log-window" id="logWindow"></div>
    </div>
  </div>
</section>

<!-- ===== TERMINAL ===== -->
<section class="section" id="terminal">
  <h2 class="section-title"><span class="cmd">$ ssh</span> visitor@piyush-yadav</h2>
  <p class="section-sub">A real interactive shell. Type <code>help</code> to explore my profile the sysadmin way.</p>
  <div class="term card" id="termShell">
    <div class="code-titlebar"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span><span class="code-file">visitor@piyush-yadav: ~</span></div>
    <div class="term-body" id="termBody" tabindex="0">
      <div id="termOut"></div>
      <div class="term-input-line">
        <span class="term-prompt">visitor@piyush-yadav:~$</span>
        <input type="text" id="termInput" autocomplete="off" spellcheck="false" aria-label="Terminal input">
      </div>
    </div>
  </div>
</section>

<!-- ===== CONTACT ===== -->
<section class="section" id="contact">
  <h2 class="section-title"><span class="cmd">$ ping</span> piyush</h2>
  <div class="contact-grid">
    <a class="card contact-card" href="mailto:<?= e($D['contact']['email']) ?>">
      <span class="contact-icon">✉️</span><span class="contact-key">EMAIL</span>
      <span class="contact-val"><?= e($D['contact']['email']) ?></span>
    </a>
    <a class="card contact-card" href="tel:<?= e($D['contact']['phone']) ?>">
      <span class="contact-icon">📞</span><span class="contact-key">PHONE</span>
      <span class="contact-val"><?= e($D['contact']['phoneDisplay']) ?></span>
    </a>
    <a class="card contact-card" href="<?= e($D['contact']['linkedin']) ?>" target="_blank" rel="noopener">
      <span class="contact-icon">💼</span><span class="contact-key">LINKEDIN</span>
      <span class="contact-val"><?= e($D['contact']['linkedinLabel']) ?></span>
    </a>
    <div class="card contact-card">
      <span class="contact-icon">📍</span><span class="contact-key">LOCATION</span>
      <span class="contact-val"><?= e($D['contact']['location']) ?></span>
    </div>
  </div>
  <div class="contact-cta">
    <a href="resume.pdf" class="btn btn-primary" download="Piyush-Yadav-Resume.pdf">⬇ Download Resume (PDF)</a>
  </div>
</section>

</main>

<footer class="footer">
  <p><span class="prompt-sign">root@piyush</span>:~$ echo "Built with Apache · PHP · and a lot of uptime" <span class="blink">_</span></p>
  <p class="footer-copy">© <?php echo date('Y'); ?> <?= e($D['profile']['name']) ?> — System Administrator &amp; Cloud Architect
    · <a class="footer-admin" href="admin.php">⚙ admin</a></p>
</footer>

<script>window.PORTFOLIO = <?= json_encode($D, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<script src="assets/js/bg.js?v=4"></script>
<script src="assets/js/main.js?v=4"></script>
<script src="assets/js/dashboard.js?v=4"></script>
<script src="assets/js/security.js?v=4"></script>
<script src="assets/js/terminal.js?v=4"></script>
</body>
</html>
