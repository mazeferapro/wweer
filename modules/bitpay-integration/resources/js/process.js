var data = { 'type': payment.type };

if (payment.type == 'credits') {
    data.quantity = payment.quantity;
} else if (payment.type == 'package') {
    data.package_id = payment.package.id;
}

axios.post('/store/bitpay/process', data).then((res) => {
    if (res.data.redirect != null)
        window.location = res.data.redirect;
});
