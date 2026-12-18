  GNU nano 8.7.1                                         default.conf
server {
    listen 80;
    server_name zereginapp.duckdns.org;

    root /var/www/html;
    index index.html index.htm;

    location / {
        try_files $uri $uri/ =404;
    }
}