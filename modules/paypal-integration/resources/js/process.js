var data = { 'type': payment.type };

if (payment.type == 'credits') {
    data.quantity = payment.quantity;
} else if (payment.type == 'package') {
    data.package_id = payment.package.id;
}

axios.post('/store/sign', data).then((res) => {
    document.getElementById('paypalItemName').value = payment.type == 'credits' ? 'Credits' : payment.package.name;
    document.getElementById('paypalAmount').value = payment.type == 'credits' ? '0.01' : (payment.package.cost_currency_discounted || payment.package.cost_currency) / 100;
    document.getElementById('paypalQuantity').value = payment.quantity;
    document.getElementById('paypalCustom').value = res.data.token;
    document.getElementById('paypalForm').submit();
});
