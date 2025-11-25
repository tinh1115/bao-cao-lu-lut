# Domain Setup: fpt-test.tinhdang.com

## Status: ⏳ Awaiting DNS Configuration

### Server Configuration
✅ Apache virtual host created and enabled
✅ Document root: `/var/www/html/app`
✅ Server IP: `4.193.189.179`
✅ Application ready to serve

### DNS Configuration Required

**Add this A record in Cloudflare:**

```
Type: A
Name: fpt-test
Content: 4.193.189.179
Proxy: ✅ Enabled (orange cloud)
TTL: Auto
```

### SSL/TLS Setup

**Cloudflare Settings (SSL/TLS tab):**
- Encryption mode: **Flexible** 
- Always Use HTTPS: **Enabled**
- Automatic HTTPS Rewrites: **Enabled**
- Minimum TLS Version: **1.2**

### Testing Commands

```bash
# Test DNS propagation
nslookup fpt-test.tinhdang.com 1.1.1.1

# Test HTTP
curl -I http://fpt-test.tinhdang.com

# Test HTTPS
curl -I https://fpt-test.tinhdang.com

# Or run the test script
/tmp/test-domain.sh
```

### Access URLs

Once DNS propagates:
- **HTTP:** http://fpt-test.tinhdang.com (redirects to HTTPS)
- **HTTPS:** https://fpt-test.tinhdang.com ✅

### Application URLs

- Homepage: https://fpt-test.tinhdang.com/
- Report List: https://fpt-test.tinhdang.com/report/list
- API Health: https://fpt-test.tinhdang.com/api/health
- Login: https://fpt-test.tinhdang.com/site/login

### Credentials

Same as before:
- Admin: admin / admin
- User: demo / demo

### Apache Virtual Host

Location: `/etc/apache2/sites-available/fpt-test.tinhdang.com.conf`

Key features:
- PHP-FPM integration
- Security headers
- Separate access/error logs
- Clean URL support

### Cloudflare Benefits

With Cloudflare proxy enabled (orange cloud):
- ✅ Free SSL/TLS certificate
- ✅ DDoS protection
- ✅ CDN (faster global access)
- ✅ Web Application Firewall (WAF)
- ✅ Always Online
- ✅ HTTP/2 & HTTP/3 support

### Optional: Origin Certificate (for Full SSL)

For "Full (strict)" SSL mode, generate Cloudflare Origin Certificate:

1. Cloudflare Dashboard → SSL/TLS → Origin Server
2. Create Certificate (15 year validity)
3. Install on server:

```bash
# Save certificate
sudo nano /etc/ssl/certs/cloudflare-origin.pem
# Paste certificate

# Save private key  
sudo nano /etc/ssl/private/cloudflare-origin.key
# Paste private key

# Update Apache config
sudo nano /etc/apache2/sites-available/fpt-test.tinhdang.com-ssl.conf
```

Then change Cloudflare SSL mode to "Full (strict)"

### Monitoring

**Logs:**
```bash
# Access log
sudo tail -f /var/log/apache2/fpt-test.tinhdang.com-access.log

# Error log
sudo tail -f /var/log/apache2/fpt-test.tinhdang.com-error.log
```

**Analytics:**
- Cloudflare Dashboard → Analytics
- Real-time traffic monitoring
- Security insights
- Performance metrics

### Troubleshooting

**DNS not resolving:**
```bash
# Check Cloudflare DNS
dig fpt-test.tinhdang.com @1.1.1.1

# Check propagation
https://www.whatsmydns.net/#A/fpt-test.tinhdang.com
```

**SSL errors:**
- Verify Cloudflare SSL mode is "Flexible"
- Check "Always Use HTTPS" is enabled
- Clear browser cache

**502 Bad Gateway:**
```bash
# Check PHP-FPM
sudo systemctl status php8.2-fpm

# Check Apache
sudo systemctl status apache2

# Restart services
sudo systemctl restart php8.2-fpm apache2
```

### Next Steps After DNS Propagation

1. ✅ Test all application pages
2. ✅ Verify HTTPS redirection
3. ✅ Check SSL certificate
4. ✅ Configure Cloudflare Page Rules
5. ✅ Enable caching
6. ✅ Set up monitoring alerts

---

**Ready to go!** Just add the DNS record in Cloudflare and test with `/tmp/test-domain.sh`
