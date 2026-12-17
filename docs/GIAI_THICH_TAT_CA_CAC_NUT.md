# Vấn đáp: bấm nút nào, mở code ở đâu, nói như thế nào?

Tài liệu dành cho trang **Nhà cung cấp của admin**, gồm: **Sửa, Thêm, Xóa, Tìm kiếm, Lọc**. Số dòng đã đối chiếu với code ngày **16/11/2026**.

**Cách học:** làm theo từng bước bên dưới. Mỗi bước có chỗ chỉ code và câu nói với thầy trong khối trích dẫn. Không cần đọc nguyên câu SQL dài.

**Cách mở đúng dòng:** trong VS Code, nhấn `Ctrl+P` để mở file, sau đó `Ctrl+G`, nhập số dòng và Enter. Đường dẫn trong bài tính từ thư mục dự án `nha-cung-cap`.

Chỉ cần mở trước hai file: [public/suppliers.php](../public/suppliers.php) và [includes/layout.php](../includes/layout.php). Form thêm/sửa hiện nằm trong `suppliers.php`, không tìm trong `supplier_form.php` cũ.

Nếu thầy hỏi “luồng hoạt động”, hãy nói theo thứ tự: **bấm nút → gửi thông tin gì → PHP xử lý gì → kết quả hiện ra đâu**.

## 1. Nút Sửa nhà cung cấp — vừa nói vừa chỉ từng đoạn code

Mở trang Nhà cung cấp của admin. Ví dụ chọn nhà cung cấp có **id=5**, đổi tên từ **Công ty An** thành **Công ty Minh**, rồi lưu. Id 5 là ví dụ; khi demo, dùng id của bản ghi thực tế.

**Có hai lần thao tác:** bấm **Sửa** để mở form có thông tin cũ; sau đó bấm **Lưu nhà cung cấp** mới cập nhật database. Code chính nằm trong `public/suppliers.php`. Số dòng được kiểm tra ngày **17/11/2026**.

### Bước 1 — Nút Sửa nằm ở đâu, bấm thì gửi gì?

**Mở `public/suppliers.php`, dòng 218**, tìm chữ `Sửa` và chỉ đúng liên kết có `action=form`:

```php
href="suppliers.php?action=form&id=<?= (int)$s['id'] ?>"
```

> “Thưa thầy, đây là liên kết của nút Sửa ở mỗi dòng nhà cung cấp. Khi bấm, trình duyệt mở suppliers.php và gửi hai tham số trên URL: action có giá trị form, còn id là mã bản ghi của nhà cung cấp được chọn.”

**Chỉ tiếp `<?= (int)$s['id'] ?>`:**

> “PHP lấy id của nhà cung cấp ở dòng hiện tại và in vào liên kết. Ví dụ id là 5 thì địa chỉ mở sẽ là suppliers.php?action=form&id=5. Lúc này mới mở form, chưa cập nhật database.”

**Đừng chỉ nhầm:** cùng dòng 218 có liên kết `action=detail&id=...` dùng cho tên nhà cung cấp. Liên kết đó mở chi tiết; nút Sửa dùng `action=form&id=...`.

### Bước 2 — PHP biết phải mở form bằng cách nào?

**Vẫn `public/suppliers.php`, dòng 3–4:**

```php
require_login();
$pageAction=input('action',$_GET) ?: 'list';
```

> “Dòng 3 kiểm tra đăng nhập admin. Dòng 4 đọc action từ URL vào biến pageAction. Vì liên kết của nút Sửa đã ghi action=form nên biến pageAction nhận giá trị form.”

**Chuyển đến dòng 55:**

```php
if ($pageAction==='form') {
```

> “Điều kiện này kiểm tra pageAction có bằng form không. Vì đúng nên chương trình chạy nhánh xử lý form bên trong.”

### Bước 3 — Chương trình biết nhà cung cấp nào cần sửa ở đâu?

**Chỉ dòng 57:**

```php
$id=isset($_GET['id'])?positive_id('id',$_GET):0;
```

> “Dòng này kiểm tra URL có id không. Có thì lấy id và kiểm tra đó là số nguyên dương. Trong ví dụ đang sửa nhà cung cấp id 5 nên biến id nhận số 5.”

**Chỉ dòng 58–59**, vào `$values`, `$record` và `SELECT * FROM suppliers WHERE id=?`:

> “Dòng 58 chuẩn bị mảng values để chứa thông tin của form. Vì id có giá trị nên dòng 59 lấy dữ liệu nhà cung cấp id 5 từ bảng suppliers. Kết quả nằm trong record. Nếu không có bản ghi đó thì báo không tìm thấy; nếu có thì đưa dữ liệu cũ vào values.”

**Chỉ dòng 60:**

> “Vì có id nên dòng này đặt tiêu đề là Sửa nhà cung cấp.”

### Bước 4 — Vì sao mở form lại thấy tên và thông tin cũ?

**Chỉ dòng 82**, vào:

```php
<input name="name" value="<?= e($values['name']) ?>" required maxlength="150">
```

> “Đây là ô tên nhà cung cấp. Phần value lấy tên trong values để điền sẵn vào ô. Ví dụ tên cũ là Công ty An thì ô sẽ hiện Công ty An. Các ô điện thoại, email và địa chỉ cũng lấy dữ liệu tương tự.”

**Chỉ dòng 62**, nếu thầy hỏi lúc mở form có lưu ngay không:

> “Lần đầu bấm Sửa là mở trang bằng GET, chưa phải POST nên bỏ qua nhánh lưu ở dòng 62. Vì vậy chỉ hiện thông tin cũ lên form, chưa chạy UPDATE.”

### Bước 5 — Đổi tên rồi bấm Lưu thì dữ liệu gửi đi đâu?

**Trên web:** đổi tên thành Công ty Minh rồi bấm Lưu nhà cung cấp.

**Chỉ `public/suppliers.php`, dòng 80**, vào `method="post"`, rồi **dòng 91**, vào nút Lưu.

> “Đây là form chứa các ô nhập và nút Lưu. Khi bấm Lưu, form gửi dữ liệu bằng POST. Vì form không ghi action riêng nên gửi về chính URL đang mở, vẫn là suppliers.php?action=form&id=5.”

**Chỉ lại dòng 57 và ô `name="name"` ở dòng 82:**

> “Id 5 vẫn được lấy từ URL để biết bản ghi cần sửa. Còn tên mới được gửi trong POST với khóa name. Nghĩa là id nằm trên URL, thông tin mới nằm trong nội dung form gửi lên.”

### Bước 6 — PHP lấy và kiểm tra tên mới như thế nào?

**Chỉ từng dòng 62–67:**

**Dòng 62 — `if($_SERVER['REQUEST_METHOD']==='POST')`:**

> “Lần này là yêu cầu POST do bấm Lưu nên chương trình chạy nhánh lưu.”

**Dòng 63 — `verify_csrf()`:**

> “Dòng này kiểm tra mã bảo vệ của form. Mã không hợp lệ thì dừng, không cho lưu.”

**Dòng 64 — `$values[$key]=input($key,$_POST)`:**

> “Vòng lặp lấy từng thông tin vừa nhập từ POST vào values. Ví dụ values ở mục name trước đó là Công ty An, bây giờ được thay bằng tên mới Công ty Minh.”

**Dòng 65:**

> “Chương trình chuyển mã nhà cung cấp thành chữ in hoa và bỏ dấu gạch ngang trong mã số thuế để thống nhất cách lưu.”

**Dòng 66 — `$errors=validate_supplier($pdo,$values,$id)`:**

> “Dòng này kiểm tra thông tin mới, chẳng hạn tên có hợp lệ và mã nhà cung cấp có bị trùng không. Những lỗi tìm được đưa vào errors. Không có lỗi thì mảng errors rỗng.”

**Dòng 67 — `if(!$errors)`:**

> “Nếu không có lỗi thì mới chạy phần cập nhật bên dưới. Nếu có lỗi thì bỏ qua cập nhật và hiện thông báo trên form để nhập lại.”

Nếu thầy hỏi kiểm tra ở đâu, **chỉ dòng 36–50**. Ví dụ **dòng 39** kiểm tra tên và **dòng 48** kiểm tra mã trùng:

> “Dòng 48 có điều kiện id khác id đang sửa. Vì vậy giữ nguyên mã cũ thì không bị coi là trùng với chính bản ghi này; chỉ báo trùng nếu mã thuộc về một nhà cung cấp khác.”

**Chỗ hiện lỗi:** `show_errors($errors)` ở **dòng 78**.

### Bước 7 — Dòng nào thực sự cập nhật database?

**Chỉ dòng 68**, vào `$params`:

> “Dòng này xếp những giá trị mới vào mảng params, theo thứ tự các cột cần cập nhật. Trong đó giá trị tên mới là Công ty Minh.”

**Chỉ dòng 70**, lần lượt vào `if($id)`, `$params[]=$id`, `UPDATE suppliers`, `WHERE id=?`:

> “Vì đang sửa nên id bằng 5 và điều kiện if id đúng. Chương trình thêm id vào cuối params rồi chạy UPDATE bảng suppliers. Các dấu hỏi nhận giá trị từ params theo đúng thứ tự. WHERE id bằng 5 giúp chỉ cập nhật nhà cung cấp đã chọn, không sửa các nhà cung cấp khác.”

> “Dòng 71 là INSERT dùng cho thêm mới. Trong lần sửa này đã vào nhánh UPDATE nên không chạy INSERT.”

**Nếu thầy hỏi lệnh SQL chạy ở đâu:** mở `includes/functions.php`, **dòng 33–35**:

```php
function execute(PDO $pdo, string $sql, array $params=[]): void {
    $stmt=$pdo->prepare($sql); $stmt->execute($params);
}
```

> “Hàm execute dùng PDO prepare để chuẩn bị câu UPDATE, sau đó truyền params vào execute để thực thi với database.”

### Bước 8 — Lưu thành công rồi chuyển đến đâu?

**Quay lại `public/suppliers.php`, dòng 72:**

```php
flash('Đã lưu nhà cung cấp.');redirect('suppliers.php?action=detail&id='.$id);
```

> “Sau khi cập nhật thành công, chương trình tạo thông báo Đã lưu nhà cung cấp và chuyển trình duyệt sang trang chi tiết, ví dụ suppliers.php?action=detail&id=5.”

**Chỉ dòng 120–122:**

> “Yêu cầu mới có action=detail nên vào nhánh xem chi tiết. Dòng 122 đọc lại thông tin nhà cung cấp id 5 từ database. Vì database đã cập nhật nên trang hiển thị tên mới là Công ty Minh.”

### Đoạn nói liền mạch sau khi đã hiểu các bước

> “Nút Sửa ở dòng 218 mở suppliers.php với action=form và id nhà cung cấp. Dòng 4 đọc action, dòng 55 chọn nhánh form. Dòng 57 nhận id, dòng 59 lấy dữ liệu cũ rồi đưa vào values để điền sẵn lên form, ví dụ ô tên ở dòng 82. Khi đổi thông tin và bấm Lưu, form ở dòng 80 gửi POST về cùng URL. Đoạn dòng 62–67 nhận thông tin mới và kiểm tra lỗi. Nếu hợp lệ, dòng 68 tạo params và dòng 70 chạy UPDATE đúng id đã chọn. Lưu xong, dòng 72 chuyển sang chi tiết; dòng 122 đọc lại database để hiện thông tin mới.”

## 2. Nút Thêm và Lưu nhà cung cấp

**Trên web:** bấm **Thêm nhà cung cấp** → điền thông tin → bấm **Lưu nhà cung cấp**.

**Luồng cần nhớ:**

```text
Thêm → mở form trống → nhập thông tin → Lưu
→ kiểm tra → INSERT → lấy id mới → hiện trang chi tiết.
```

### Bước 1 — Bấm Thêm thì có thêm ngay vào database không?

**Chỉ code:** mở `public/suppliers.php`, **dòng 207**, chỉ liên kết `href="suppliers.php?action=form"` có chữ `Thêm nhà cung cấp`.

> “Khi bấm Thêm nhà cung cấp, trình duyệt mở suppliers.php với action=form. Khác với nút Sửa, liên kết này không truyền id. Bước này mới mở màn hình nhập liệu, chưa thêm vào database.”

### Bước 2 — Vì sao cùng một form mà lần này các ô lại trống?

**Chỉ code:** `public/suppliers.php`, **dòng 55–60**, chỉ dòng 57 rồi dòng 58.

> “Vì URL không có id nên dòng 57 gán id bằng 0. Dòng 58 tạo values với các ô mặc định trống. Điều kiện if id ở dòng 59 không chạy, nên không lấy dữ liệu cũ. Dòng 60 đặt tiêu đề là Thêm nhà cung cấp.”

**Chỉ tiếp dòng 76 và 83**.

> “Dòng 76 lấy danh sách nhóm từ bảng categories. Dòng 83 đưa danh sách đó vào ô chọn Nhóm cung cấp để người dùng chọn.”

### Bước 3 — Nhập xong và bấm Lưu thì xử lý ra sao?

**Chỉ code:** `public/suppliers.php`, **dòng 80–91**, chỉ form POST và nút Lưu; sau đó chuyển lên **dòng 62–67**.

> “Người dùng nhập các ô rồi bấm Lưu. Form gửi POST về cùng URL action=form. PHP nhận dữ liệu ở dòng 64, chuẩn hóa mã ở dòng 65 và kiểm tra dữ liệu ở dòng 66. Có lỗi thì hiện lại form với thông báo để sửa, chưa chạy lệnh thêm.”

**Nếu cần chỉ chỗ báo lỗi:** dòng **78** gọi `show_errors($errors)`; nội dung kiểm tra nằm ở **dòng 36–50**.

### Bước 4 — Dòng nào thực sự thêm một bản ghi?

**Chỉ code:** `public/suppliers.php`, **dòng 70–72**, tập trung vào dòng 71:

```text
else → INSERT INTO suppliers → lastInsertId()
```

> “Vì thêm mới nên id bằng 0, không vào nhánh UPDATE mà vào else ở dòng 71. INSERT INTO suppliers thêm một dòng mới với dữ liệu vừa nhập. lastInsertId lấy id mà database vừa tạo. Dòng 72 thông báo thành công và chuyển sang trang chi tiết bằng id mới đó.”

### Câu nói liền mạch khi thầy hỏi nhanh

> “Bấm Thêm ở dòng 207 sẽ mở form không có id. Đoạn dòng 57–60 tạo dữ liệu mặc định để hiện form trống. Nhập xong và bấm Lưu thì form gửi POST, dòng 62–67 nhận và kiểm tra. Nếu hợp lệ, do id bằng 0 nên dòng 71 chạy INSERT. Sau đó lấy id mới và dòng 72 chuyển đến trang chi tiết.”

**Phân biệt dễ nhớ:** Thêm và Sửa dùng chung form và bước kiểm tra. **Không có id → INSERT; có id → UPDATE.** Chỉ bấm nút mở form thì chưa ghi dữ liệu.

## 3. Nút Xóa và Xác nhận xóa

**Trên web:** chọn một dòng → bấm **Xóa** → xem tên trên màn hình xác nhận → bấm **Xác nhận xóa**.

**Luồng cần nhớ:**

```text
Xóa → gửi id bằng POST → hiện màn hình xác nhận, chưa xóa
→ Xác nhận xóa → gửi id và confirm=1 → DELETE → về danh sách.
```

### Bước 1 — Bấm Xóa thì gửi gì?

**Chỉ code:** `public/suppliers.php`, **dòng 218**, tìm đoạn `<form action="suppliers.php?action=delete" method="post">`, ô ẩn `name="id"` và nút `Xóa`.

> “Mỗi dòng có một form Xóa riêng. Khi bấm, form gửi POST đến action=delete, kèm id của đúng nhà cung cấp ở dòng đó. Id được đặt trong ô ẩn nên người dùng không phải tự nhập.”

### Bước 2 — Vì sao chưa xóa ngay mà hỏi xác nhận?

**Chỉ code:** `public/suppliers.php`, **dòng 98–106**, lần lượt chỉ `require_post()`, `verify_csrf()`, `$id`, `if(input('confirm',$_POST)!=='1')` và `return`.

> “PHP vào nhánh delete, kiểm tra yêu cầu POST và mã bảo vệ form. Dòng 101 nhận id; dòng 102 lấy bản ghi để biết nhà cung cấp nào sắp bị xóa. Lần bấm đầu chưa có confirm bằng 1 nên dòng 105 gọi màn hình xác nhận, sau đó return. Vì dừng ở đây nên chưa chạy DELETE.”

### Bước 3 — Nút Xác nhận xóa nằm ở đâu?

**Chỉ code:** mở `includes/layout.php`, **dòng 137–142**. Chỉ form POST, ô ẩn `confirm` và nút `Xác nhận xóa`.

```html
<input type="hidden" name="confirm" value="1">
```

> “Đây là form xác nhận. Khi bấm Xác nhận xóa, form gửi lại id và gửi thêm confirm bằng 1 về nhánh delete. Nếu bấm Hủy thì quay về danh sách, không gửi yêu cầu xóa.”

### Bước 4 — Lần xác nhận thực sự xóa thế nào?

**Chỉ code:** quay lại `public/suppliers.php`, **dòng 104–115**, chỉ điều kiện confirm rồi dòng 109:

```php
execute($pdo,'DELETE FROM suppliers WHERE id=?',[$id]);
```

> “Ở lần gửi thứ hai, confirm đã bằng 1 nên bỏ qua màn hình xác nhận. Chương trình chạy DELETE ở dòng 109, chỉ xóa bản ghi có id đó. Xóa xong thì tạo thông báo và dòng 115 chuyển về danh sách.”

**Chỉ thêm dòng 112 nếu thầy hỏi vì sao có bản ghi không xóa được:**

> “Nếu nhà cung cấp đã có đánh giá hoặc báo giá liên quan, database chặn xóa để giữ dữ liệu liên kết. Chương trình bắt lỗi và thông báo chuyển sang Ngừng hợp tác thay vì xóa.”

### Câu nói liền mạch khi thầy hỏi nhanh

> “Nút Xóa ở dòng 218 gửi id bằng POST vào nhánh delete. Dòng 101–102 nhận id và tìm bản ghi. Lần đầu chưa có confirm nên dòng 104–106 hiện màn hình xác nhận rồi dừng. Nút xác nhận nằm trong layout.php dòng 142, gửi thêm confirm bằng 1. Khi đó suppliers.php mới chạy DELETE ở dòng 109 rồi quay về danh sách.”

## 4. Nút Tìm kiếm — vừa nói vừa chỉ từng đoạn code

Phần này giải thích **ô tìm kiếm và nút Tìm kiếm / Lọc trên trang Nhà cung cấp của admin**. Mở sẵn hai file `public/suppliers.php` và `includes/layout.php`. Dùng `Ctrl+G` để đến số dòng.

**Ví dụ xuyên suốt:** nhập chữ `Minh`, tìm các nhà cung cấp có mã, tên, điện thoại hoặc mã số thuế chứa chữ đó. Các số dòng dưới đây được kiểm tra ngày **17/11/2026**.

### Bước 1 — Chỉ ô tìm kiếm trên giao diện rồi tìm code của ô đó

**Mở `public/suppliers.php`, dòng 209**, chỉ vào `<input name="q" ...>`.

> “Thưa thầy, đây là ô người dùng nhập từ khóa tìm kiếm. Ô này có name là q. Ví dụ em nhập Minh thì giá trị gửi đi mang tên q và có nội dung Minh.”

**Chỉ thêm `value="<?= e($filters['q']) ?>"` ở cùng dòng:**

> “Phần value điền lại từ khóa đang tìm vào ô, để khi xem kết quả người dùng vẫn thấy mình đã nhập gì.”

### Bước 2 — Chỉ form chứa ô tìm kiếm và nút bấm

**Vẫn `public/suppliers.php`, dòng 208:**

```html
<form id="filter-form" class="filters" method="get" action="suppliers.php">
```

> “Ô tìm kiếm nằm trong form này. Id filter-form giúp JavaScript tìm đúng form. Method get nghĩa là gửi thông tin bằng GET. Action suppliers.php là file nhận yêu cầu tìm kiếm.”

**Chỉ tiếp dòng 213:**

```html
<button class="btn primary">Tìm kiếm / Lọc</button>
```

> “Đây là nút Tìm kiếm / Lọc. Nút nằm trong form và mặc định là nút gửi form. Khi em bấm, form phát sinh sự kiện submit.”

**Chỉ dòng 226:**

```php
ajax_search('filter-form','supplier-results');
```

> “Dòng này gọi phần hỗ trợ AJAX, truyền vào id của form tìm kiếm và id vùng hiển thị kết quả. Hàm ajax_search nằm trong includes/layout.php.”

### Bước 3 — Khi bấm nút, đoạn code nào chạy ở trình duyệt?

**Chuyển sang `includes/layout.php`, dòng 62–63:**

> “JavaScript lấy form tìm kiếm vào biến form, lấy vùng kết quả vào biến results. Các id này chính là hai giá trị vừa truyền ở suppliers.php dòng 226.”

**Chỉ dòng 113:**

```javascript
form.addEventListener('submit', event => { event.preventDefault(); search(formUrl()); });
```

> “Dòng này lắng nghe sự kiện gửi form. Khi bấm Tìm kiếm, preventDefault ngăn trình duyệt tải lại cả trang. Sau đó formUrl tạo địa chỉ tìm kiếm, còn search gửi yêu cầu lấy kết quả.”

### Bước 4 — Chữ Minh được đưa vào URL thế nào?

**Vẫn `includes/layout.php`, dòng 67–71**, chỉ từng dòng 68, 69, 70:

```javascript
const url = new URL(form.action, location.href);
url.search = new URLSearchParams(new FormData(form));
url.searchParams.set('page', '1');
```

> “Dòng 68 lấy địa chỉ nhận form là suppliers.php. Dòng 69 đọc các ô trong form rồi đưa vào tham số URL. Ô có tên q và em nhập Minh nên URL sẽ có q=Minh. Dòng 70 đưa số trang về 1 để bắt đầu xem kết quả tìm mới.”

**Ví dụ URL có thể gửi:**

```text
suppliers.php?q=Minh&category_id=&status=&rating=&page=1
```

> “Các mục nhóm, trạng thái và đánh giá đang để Tất cả nên giá trị trống. Nếu có chọn thì chúng cũng được gửi cùng từ khóa.”

### Bước 5 — Gửi yêu cầu sang PHP ở đâu?

**Vẫn `includes/layout.php`, dòng 82–85:**

```javascript
const response = await fetch(url, {
    method: 'GET', signal: controller.signal,
    headers: {'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest'}
});
```

> “Fetch gửi yêu cầu GET đến URL vừa tạo và chờ PHP trả kết quả. File nhận vẫn là suppliers.php; không có file API riêng. JavaScript gửi yêu cầu, còn PHP mới truy vấn database.”

### Bước 6 — PHP nhận từ khóa ở đâu?

**Quay lại `public/suppliers.php`, dòng 204:**

```php
$data=supplier_page($pdo,$_GET); $filters=$data['filters'];
```

> “Khi yêu cầu đến, PHP chạy lại file. Các tham số URL nằm trong GET. Dòng 204 truyền chúng vào hàm supplier_page để lấy danh sách phù hợp.”

**Chỉ dòng 26–27**, vào `supplier_filters($source)`; sau đó **chỉ dòng 8**, vào `input('q',$source)`.

> “Trong supplier_page, dòng 27 gọi supplier_filters để đọc thông tin tìm kiếm. Ở dòng 8, chương trình lấy giá trị q; trong ví dụ này là chữ Minh. Giá trị đó được giữ trong mục q của mảng filters.”

### Bước 7 — Từ khóa biến thành điều kiện tìm như thế nào?

**Vẫn `public/suppliers.php`, dòng 27**, chỉ `supplier_where($filters)`; sau đó chuyển đến **dòng 15–17**:

```php
if($f['q']!=='') {
    $parts[]='(s.code LIKE ? OR s.name LIKE ? OR s.phone LIKE ? OR s.tax_code LIKE ?)';
    for($i=0;$i<4;$i++) $params[]='%'.$f['q'].'%';
}
```

> “Hàm supplier_where tạo điều kiện tìm kiếm. Nếu từ khóa không rỗng thì tìm trong mã, tên, điện thoại hoặc mã số thuế. Dòng 16 dùng OR nên chỉ cần một trong bốn thông tin khớp là được.”

**Chỉ dòng 17:**

> “Dòng này thêm dấu phần trăm hai bên, biến Minh thành phần trăm Minh phần trăm. Trong LIKE, cách viết này cho phép tìm thông tin có chứa Minh, nên không cần nhập đầy đủ tên. Có bốn dấu hỏi trong câu SQL nên vòng lặp đưa cùng từ khóa vào mảng params bốn lần.”

**Chỉ dòng 24:**

> “Dòng này trả về phần WHERE và các giá trị cần truyền vào câu SQL. Đến đây mới tạo điều kiện, chưa lấy danh sách từ database.”

### Bước 8 — Dòng nào truy vấn database?

**Vẫn `public/suppliers.php`, dòng 28–34:**

```php
$base=supplier_select().$where;
```

> “Dòng 28 ghép câu SELECT nhà cung cấp với điều kiện WHERE vừa tạo. Dòng 29 đếm số kết quả để phân trang. Dòng 33 gọi all_rows để lấy danh sách phù hợp, tối đa 8 nhà cung cấp cho một trang. Dòng 34 trả dữ liệu về cho biến data ở dòng 204.”

**Nếu thầy yêu cầu chỉ chỗ thực sự chạy SQL:** mở `includes/functions.php`, **dòng 30–32**, chỉ `prepare`, `execute`, `fetchAll`.

> “Trong hàm all_rows, PDO chuẩn bị câu SQL bằng prepare, truyền các giá trị tìm kiếm vào execute rồi lấy các dòng kết quả bằng fetchAll.”

### Bước 9 — PHP đưa kết quả vào bảng ở đâu?

**Quay lại `public/suppliers.php`, dòng 215–218**, chỉ `id="supplier-results"`, `foreach($data['rows'] as $s)` và các ô hiển thị.

> “Đây là vùng kết quả tìm kiếm. Vòng foreach ở dòng 217 duyệt các nhà cung cấp tìm được để tạo từng dòng HTML trong bảng. Ví dụ tên nhà cung cấp được in ở dòng 218. Nếu không có kết quả thì dòng 216 hiện thông báo Không tìm thấy nhà cung cấp.”

### Bước 10 — Vì sao bảng đổi mà không tải lại cả trang?

**Chuyển sang `includes/layout.php`, dòng 92–99**, chỉ lần lượt:

```javascript
const html = await response.text();
```

> “Dòng 92 nhận HTML mà PHP vừa trả về.”

```javascript
const page = new DOMParser().parseFromString(html, 'text/html');
const next = page.getElementById(results.id);
```

> “Dòng 94–95 đọc HTML đó và lấy riêng vùng supplier-results của kết quả mới.”

```javascript
results.innerHTML = next.innerHTML;
```

> “Dòng 98 thay nội dung vùng kết quả cũ bằng kết quả mới. Dòng 99 cập nhật số nhà cung cấp tìm được. Vì chỉ thay vùng danh sách nên menu và ô nhập vẫn ở nguyên trên trang. Đây là phần AJAX.”

### Nếu thầy hỏi vì sao chỉ gõ chữ cũng tự tìm

**Chỉ `includes/layout.php`, dòng 114–118**, vào sự kiện `input` và số `350`:

> “Ngoài bấm nút, chương trình còn lắng nghe lúc người dùng gõ chữ. Mỗi lần gõ thì hủy lần hẹn cũ; khi dừng gõ 350 mili giây mới gọi cùng hàm tìm kiếm. Vì vậy không cần bấm nút vẫn có kết quả.”

### Đoạn nói liền mạch sau khi đã hiểu các bước

> “Ô tìm kiếm nằm ở suppliers.php dòng 209, có tên q, và nút gửi nằm ở dòng 213. Khi bấm nút, layout.php dòng 113 bắt sự kiện để ngăn tải lại trang. Dòng 68–70 tạo URL mang từ khóa, rồi dòng 82 gửi GET bằng fetch. PHP nhận tham số ở suppliers.php dòng 204, đọc q ở dòng 8, tạo điều kiện LIKE ở dòng 16–17 và truy vấn danh sách ở dòng 33. Sau đó PHP dựng các dòng bảng ở dòng 217. Cuối cùng layout.php dòng 92–98 nhận HTML và thay vùng kết quả, nên danh sách đổi mà không tải lại cả trang.”

**Nếu thầy hỏi PHP thuần sao có JavaScript:**

> “Backend của em là PHP thuần, dùng PDO truy vấn database. AJAX cần một đoạn JavaScript ở trình duyệt để gửi yêu cầu và cập nhật giao diện. Việc tìm dữ liệu vẫn do PHP xử lý.”

## 5. Lọc nhà cung cấp

**Trên web:** chọn **Nhóm**, **Trạng thái** hoặc **Đánh giá**. Kết quả đổi ngay khi chọn; có thể bấm **Tìm kiếm / Lọc** để gửi lại các điều kiện đang chọn.

**Luồng cần nhớ:**

```text
Chọn điều kiện → gửi bằng AJAX → PHP tạo WHERE tương ứng
→ SELECT các bản ghi thỏa điều kiện → cập nhật danh sách.
```

### Bước 1 — Các điều kiện lọc nằm ở đâu?

**Chỉ code:** `public/suppliers.php`, **dòng 210–212**, chỉ ba ô select có tên `category_id`, `status`, `rating`.

> “Đây là ba điều kiện lọc: nhóm, trạng thái hợp tác và mức đánh giá. Giá trị người dùng chọn sẽ gửi lên bằng các tên category_id, status và rating.”

### Bước 2 — Chọn xong thì đoạn nào gửi yêu cầu?

**Chỉ code:** `includes/layout.php`, **dòng 120**, chỉ sự kiện `change` và `search(formUrl())`.

> “Đoạn này bắt việc thay đổi ô chọn. Khi em chọn một trạng thái, chương trình gọi search để gửi AJAX ngay. Nó lấy toàn bộ form nên vẫn giữ từ khóa đang tìm và các điều kiện khác.”

> “Nếu em bấm nút Tìm kiếm / Lọc thì đi qua sự kiện submit ở dòng 113, sau đó vẫn gọi cùng hàm search. Phần gửi và thay bảng giống luồng tìm kiếm vừa trình bày.”

### Bước 3 — PHP biến lựa chọn thành điều kiện lọc thế nào?

**Chỉ code:** `public/suppliers.php`, **dòng 5–11**, chỉ các khóa `category_id`, `status`, `rating`.

> “Hàm supplier_filters đọc các giá trị gửi lên và kiểm tra giá trị hợp lệ. Ví dụ trạng thái chỉ nhận active hoặc inactive. Chọn Tất cả thì không thêm điều kiện cho mục đó.”

**Chỉ tiếp dòng 19–24**, vào từng câu điều kiện:

```php
if($f['category_id']) {$parts[]='s.category_id=?';$params[]=$f['category_id'];}
if($f['status']!=='') {$parts[]='s.status=?';$params[]=$f['status'];}
if($f['rating']==='low') $parts[]='r.avg_score < 3';
if($f['rating']==='good') $parts[]='r.avg_score >= 4';
if($f['rating']==='unrated') $parts[]='r.avg_score IS NULL';
```

> “Chọn nhóm thì thêm điều kiện category_id. Chọn trạng thái thì thêm điều kiện status. Mức đánh giá được đổi thành điều kiện về điểm trung bình: dưới 3, từ 4 trở lên hoặc chưa có điểm. Dòng 24 nối các điều kiện bằng AND, nghĩa là nhà cung cấp phải thỏa tất cả điều kiện đã chọn.”

**Ví dụ vừa thao tác vừa nói:**

> “Em chọn nhóm Văn phòng phẩm và trạng thái Đang hợp tác. Kết quả phải vừa thuộc nhóm Văn phòng phẩm, vừa đang hợp tác. Nếu em nhập thêm từ khóa Minh thì còn phải khớp từ khóa đó nữa.”

### Bước 4 — Lọc xong hiển thị ra sao?

**Chỉ code:** `public/suppliers.php`, **dòng 27–33**, rồi `includes/layout.php`, **dòng 98–99**.

> “Các điều kiện được ghép vào SELECT, dòng 33 lấy danh sách thỏa điều kiện. PHP dựng lại HTML của bảng. AJAX nhận HTML và thay vùng kết quả, nên lọc cũng không tải lại toàn bộ trang.”

**Nếu thầy hỏi Bỏ lọc:** chỉ `public/suppliers.php`, **dòng 213**, liên kết `href="suppliers.php"`.

> “Bỏ lọc mở lại trang không kèm tham số, nên xóa cả từ khóa và các điều kiện đang chọn. Đây là liên kết mở trang bình thường.”

### Câu nói liền mạch khi thầy hỏi nhanh

> “Các ô lọc nằm ở suppliers.php dòng 210–212. Khi chọn, layout.php dòng 120 bắt sự kiện và gửi các lựa chọn bằng AJAX. PHP đọc chúng trong supplier_filters, rồi dòng 19–24 tạo điều kiện WHERE và nối bằng AND. Dòng 33 truy vấn các nhà cung cấp phù hợp. Cuối cùng layout.php dòng 98 thay bảng kết quả mà không tải lại toàn bộ trang.”

## Bảng nhắc đường đi trước khi vào vấn đáp

| Nút | Thứ tự mở code để chỉ |
| --- | --- |
| Sửa | `suppliers.php`: **218 → 4 → 55–60 → 82 → 62–70 → 72** |
| Thêm | `suppliers.php`: **207 → 55–60 → 80–91 → 62–67 → 71–72** |
| Xóa | `suppliers.php`: **218 → 98–106** → `layout.php`: **137–142** → `suppliers.php`: **109–115** |
| Tìm kiếm | `suppliers.php`: **208–213, 226** → `layout.php`: **113, 82–85** → `suppliers.php`: **204, 15–17, 26–33, 215–221** → `layout.php`: **92–99** |
| Lọc | `suppliers.php`: **210–212** → `layout.php`: **120** → `suppliers.php`: **5–11, 19–24, 27–33** → `layout.php`: **98–99** |

**Nếu thầy hỏi ‘Hàm này thực sự chạy SQL ở đâu?’**, mới mở thêm [includes/functions.php](../includes/functions.php):

- **Dòng 27–29, `one`:** chạy truy vấn và lấy một bản ghi, ví dụ lấy nhà cung cấp cần sửa.
- **Dòng 30–32, `all_rows`:** chạy truy vấn và lấy nhiều bản ghi, ví dụ danh sách tìm kiếm.
- **Dòng 33–35, `execute`:** chạy lệnh ghi dữ liệu như INSERT, UPDATE, DELETE.

> “Các hàm này dùng PDO prepare và execute. Dấu hỏi trong SQL là chỗ nhận dữ liệu từ mảng params; chương trình truyền dữ liệu riêng khi thực thi câu lệnh.”

**Mẹo khi quên lời:** chỉ vào nút trước, đọc URL hoặc form của nó, rồi lần theo **nhận dữ liệu → kiểm tra → câu SQL → hiển thị/chuyển trang**. Mỗi lần bấm hoặc gửi AJAX tạo một yêu cầu mới; PHP chạy lại file từ đầu để xử lý yêu cầu đó.
