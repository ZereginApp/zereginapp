server {
    listen 80;
    server_name zereginapp.duckdns.org;

    root /var/www/html/public;
    index index.html index.htm;

    location ~ \.php$ {
        fastcgi_pass php:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param PHP_VALUE "error_log=/etc/nginx/conf.d/php_error.log";
        fastcgi_buffers 16 16k;
        fastcgi_buffer_size 32k;
        include fastcgi_params;
    }

    location / {
        try_files $uri $uri/ =404;
    }
}