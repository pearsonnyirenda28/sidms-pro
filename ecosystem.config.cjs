module.exports = {
  apps: [{
    name: 'sidms-worker',
    script: 'C:\\xampp\\php\\php.exe',   // full path to PHP
    args: 'artisan queue:work --sleep=3 --tries=3 --max-time=3600',
    cwd: 'C:\\xampp\\htdocs\\sidms-pro',
    interpreter: 'none',                 // important: do not use node as interpreter
    watch: false,
    autorestart: true,
    max_restarts: 10,
    min_uptime: '10s',
    log_date_format: 'YYYY-MM-DD HH:mm:ss Z',
    error_file: 'C:\\xampp\\htdocs\\sidms-pro\\storage\\logs\\pm2-worker-error.log',
    out_file: 'C:\\xampp\\htdocs\\sidms-pro\\storage\\logs\\pm2-worker-out.log',
    env: {
      NODE_ENV: 'production'
    }
  }, {
    name: 'sidms-reverb',
    script: 'C:\\xampp\\php\\php.exe',
    args: 'artisan reverb:start --host=0.0.0.0',
    cwd: 'C:\\xampp\\htdocs\\sidms-pro',
    interpreter: 'none',
    watch: false,
    autorestart: true,
    max_restarts: 10,
    min_uptime: '10s',
    log_date_format: 'YYYY-MM-DD HH:mm:ss Z',
    error_file: 'C:\\xampp\\htdocs\\sidms-pro\\storage\\logs\\pm2-reverb-error.log',
    out_file: 'C:\\xampp\\htdocs\\sidms-pro\\storage\\logs\\pm2-reverb-out.log',
    env: {
      NODE_ENV: 'production'
    }
  }]
};