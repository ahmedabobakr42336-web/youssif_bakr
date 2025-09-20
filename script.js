// زيادة / نقصان الكمية في صفحة المنتج
window.increaseQty = function(button) {
    let qtyElem = button.parentElement.querySelector(".quantity");
    let currentQty = parseInt(qtyElem.textContent);
    qtyElem.textContent = currentQty + 1;
};

window.decreaseQty = function(button) {
    let qtyElem = button.parentElement.querySelector(".quantity");
    let currentQty = parseInt(qtyElem.textContent);
    if (currentQty > 1) qtyElem.textContent = currentQty - 1;
};

// إضافة منتج للسلة وإظهار إشعار
window.addToCart = function(button) {
    const product = button.closest('.product');
    const id = product.dataset.id;
    const name = product.dataset.name;
    const price = parseFloat(product.dataset.price);
    const discount = parseFloat(product.dataset.discount) || 0;
    const quantity = parseInt(product.querySelector('.quantity').textContent);

    const finalPrice = price - (price * discount / 100);

    // تحديث السلة في الجلسة عبر form submit مخفي
    let form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    form.innerHTML = `
        <input type="hidden" name="add_to_cart" value="1">
        <input type="hidden" name="id" value="${id}">
        <input type="hidden" name="name" value="${name}">
        <input type="hidden" name="price" value="${finalPrice}">
        <input type="hidden" name="image" value="${product.querySelector('img').src}">
        <input type="hidden" name="quantity" value="${quantity}">
    `;
    document.body.appendChild(form);
    form.submit();

    // عرض إشعار Toast
    showToast(`✅ تم إضافة ${quantity} × ${name} إلى السلة`);
};

// === عرض Toast رسالة قصيرة ===
function showToast(msg){
    let toast = document.getElementById('toast');
    if(!toast){
        toast = document.createElement('div');
        toast.id = 'toast';
        toast.style = 'position:fixed;top:20px;right:20px;background:#2e7d32;color:#fff;padding:15px 20px;border-radius:8px;box-shadow:0 4px 10px rgba(0,0,0,0.2);z-index:1000;';
        document.body.appendChild(toast);
    }
    toast.textContent = msg;
    toast.style.display = 'block';
    setTimeout(()=>{ toast.style.display = 'none'; },3000);
}

document.addEventListener('DOMContentLoaded', () => {
    const cartCountEl = document.getElementById('cart-count');
    if(cartCountEl){
        const count = parseInt(cartCountEl.dataset.count) || 0;
        if(count > 0){
            cartCountEl.style.display = 'inline-block';
            cartCountEl.textContent = count;
        } else {
            cartCountEl.style.display = 'none';
        }
    }
});
 // تعديل الكمية في كل كارت
    function changeQuantity(button, delta) {
      const quantitySpan = button.parentElement.querySelector('.quantity');
      let quantity = parseInt(quantitySpan.textContent);
      quantity += delta;
      if (quantity < 1) quantity = 1;
      quantitySpan.textContent = quantity;
    }

    // ربط زر "أضف إلى السلة" بالكمية المختارة
    document.querySelectorAll('.add-to-cart').forEach(button => {
      button.addEventListener('click', () => {
        const card = button.closest('.card');
        const id = card.getAttribute('data-id');
        const name = card.getAttribute('data-name');
        const price = parseFloat(card.getAttribute('data-price'));
        const image = card.getAttribute('data-image');
        const quantity = parseInt(card.querySelector('.quantity').textContent);

        // هنا يتم تنفيذ العملية المطلوبة (مثلاً إرسالها إلى السلة أو تخزينها)
        console.log(`✅ تم إضافة المنتج للسلة:
          - ID: ${id}
          - الاسم: ${name}
          - السعر: ${price}
          - الكمية: ${quantity}
          - الصورة: ${image}
        `);

        alert(`تم إضافة ${quantity} × ${name} إلى السلة`);
      });
    });
    function increaseQty(button) {
      const qtySpan = button.parentElement.querySelector('.quantity');
      qtySpan.textContent = parseInt(qtySpan.textContent) + 1;
    }

    function decreaseQty(button) {
      const qtySpan = button.parentElement.querySelector('.quantity');
      const currentQty = parseInt(qtySpan.textContent);
      if (currentQty > 1) {
        qtySpan.textContent = currentQty - 1;
      }
    }
    function addToCart(button) {
      const product = button.closest('.product');
      const name = product.getAttribute('data-name');
      const price = parseFloat(product.getAttribute('data-price'));
      const quantity = parseInt(product.querySelector('.quantity').textContent);

      // استرجاع السلة من localStorage
      let cart = JSON.parse(localStorage.getItem('cart')) || [];

      // تحقق إن كان المنتج مضاف من قبل
      const existingItem = cart.find(item => item.name === name);
      if (existingItem) {
        existingItem.quantity += quantity;
      } else {
        cart.push({ name, price, quantity });
      }

      // حفظ السلة من جديد
      localStorage.setItem('cart', JSON.stringify(cart));

      alert('تمت إضافة المنتج إلى السلة!');
    }
    