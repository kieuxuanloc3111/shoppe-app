# Nhật ký làm việc

Ghi mới thêm vào cuối. Mới nhất ở dưới cùng.

---

## 2026-07-18 — Dọn luồng route admin/client
- **Làm gì:** Phân tích project, phát hiện lộn xộn: có 2 client trùng (blade `Frontend/*`
  và React SPA), route admin/client trộn lẫn trong web.php, trùng tên route (`blog.index`),
  Redux chết, file rác.
- **Vì sao:** Trước khi nâng cấp phải làm sạch, chốt kiến trúc: admin = blade, client = React.
- **File đụng:** (chỉ phân tích, chưa sửa)

## 2026-07-18 — Phase 1: bù tính năng React còn thiếu
- **Làm gì:** Thêm forgot-password + search (search/advanced/filter-price) vào API
  (`Api/ProductController`, `Api/AuthController`) và React (`Search.js`, `ForgotPassword.js`,
  `ResetPassword.js`). Reset link email trỏ về React (`AppServiceProvider`). Wire ô search Header.
- **Vì sao:** Chuẩn bị xóa blade client — React phải phủ hết tính năng trước, không mất chức năng.
- **File đụng:** Api/ProductController, Api/AuthController, AppServiceProvider, .env,
  routes/api.php, frontend Search/ForgotPassword/ResetPassword/Header/Login, index.js

## 2026-07-18 — Phase 2: xóa blade client
- **Làm gì:** Xóa toàn bộ `Frontend/*` controllers, `views/frontend/*`, MemberMiddleware,
  HomeController, welcome/home.blade, auth/passwords+verify+register. web.php còn admin-only.
  Root `/` redirect: chưa login→login, admin→dashboard. `advancedSearch` thêm paginate(6).
- **Vì sao:** Chốt kiến trúc admin=blade / client=React. Bỏ client trùng.
- **File đụng:** routes/web.php (viết lại), bootstrap/app.php (bỏ alias member), nhiều file bị xóa

## 2026-07-18 — Admin không được quên mật khẩu
- **Làm gì:** Guard `forgotPassword` chỉ gửi reset link cho member (level 0). Email admin →
  im lặng, cùng 1 message (chống dò email). Admin reset bị tắt trong Auth::routes.
- **Vì sao:** Thỏa thuận admin=blade riêng, không dùng chung luồng reset với client React.
- **File đụng:** Api/AuthController

## 2026-07-18 — Sửa migration khớp DB thật
- **Làm gì:** Dump schema DB `shoppe`, so với migration. Gộp cột thêm-tay vào create:
  users (phone varchar20, address varchar500, level int, remember_token), products
  (sale/status → boolean). Xóa 4 file add_* thừa. Không chạy migrate.
- **Vì sao:** Migration lệch DB do sửa cột bằng tay; làm sạch để migrate:fresh tái tạo đúng.
- **File đụng:** create_users, create_products migrations; xóa add_level/remember/status/blogs-timestamps

## 2026-07-18 — Chốt thiết kế marketplace + tạo ai-workspace
- **Làm gì:** Reframe project thành sàn nhiều người bán (Shopee/Lazada). Thiết kế backend
  toàn diện (ERD, escrow, bộ máy hoa hồng theo phí Shopee VN thật, 5 phase) → design doc artifact.
  Chốt 4 quyết định: gộp tài khoản, escrow, phân loại theo loại SP, VNPay. Tạo ai-workspace.
- **Vì sao:** Định hướng nâng cấp toàn diện trước khi code.
- **File đụng:** ai-workspace/* (mới)

## 2026-07-18 — Chốt quyết định #3: có cả category + variant
- **Làm gì:** Làm rõ #3. Sàn có CẢ: category (danh mục: quần áo/đồ ăn) VÀ variant
  (size/màu trong 1 sản phẩm, giá+tồn kho ở variant). Bỏ flag ⚠️ trong ROADMAP.
- **Vì sao:** Sàn bán quần áo/giày → 1 sản phẩm nhiều size/màu, cần bảng variant.
- **File đụng:** ai-workspace/ROADMAP.md

## 2026-07-18 — Lên plan P0 (vai trò & catalog)
- **Làm gì:** Chia P0 thành 8 task (T1-T8) có test riêng. Chốt 4 giả định: chỉ migration
  không seed, variant đủ dùng (options+variants JSON), bỏ cột rác, email verify để P3.
  3/4 "lỗi chặn" dời sang P1 (sống trong checkout). Export plan ra file.
- **Vì sao:** Muốn chắc trước khi code.
- **File đụng:** ai-workspace/plans/p0-role-catalog-2026-07-18.md (mới)

## 2026-07-18 — P0/T1: vai trò & trạng thái user
- **Làm gì:** Đổi `users.level`(int) → `role`(enum admin/user) + `status`(active/banned) +
  `email_verified_at`. Sửa mọi chỗ dùng level tận gốc: User model (fillable, isAdmin(),
  hidden remember_token, bỏ duplicate Notifiable), AdminMiddleware, web.php redirect,
  LoginController, Api/AuthController (register/login/forgot), Admin/UserController
  (validate/update/destroy), blade user edit+index. Bỏ cast password=>hashed (tránh double-hash).
- **Vì sao:** Nền phân quyền marketplace; role rõ nghĩa hơn level; gộp tài khoản.
- **File đụng:** create_users migration, User, AdminMiddleware, web.php, LoginController,
  Api/AuthController, Admin/UserController, admin/user/edit+index.blade
- **Quy tắc mới:** lệnh chạy thật do người dùng chạy, AI chỉ chạy để tự test/debug (ghi ở CLAUDE.md).

## 2026-07-18 — Thêm track admin blade vào ROADMAP
- **Làm gì:** Làm rõ: client CÓ tự đăng ký (React Register + /api/register); admin KHÔNG
  tạo user (đúng thực tế). Admin blade là track song song — mỗi phase backend xong thêm
  màn admin tương ứng (duyệt shop, cấu hình phí, đơn, payout, dispute, doanh thu).
- **Vì sao:** User hỏi sao 5 phase không nhắc nâng cấp admin. Ghi để không quên.
- **File đụng:** ai-workspace/ROADMAP.md

## 2026-07-18 — P0/T2: shops + mở gian hàng
- **Làm gì:** Bảng `shops` (user_id unique, name, slug unique, logo, description,
  status pending/active/suspended [dev mặc định active], rating_avg, followers). Shop model
  (belongsTo User). User: thêm `shop()` hasOne + `isSeller()` (user + shop active).
  SellerMiddleware + alias `seller`. Api/ShopController: POST /shops (mở, chặn nếu đã có),
  GET /shops/{slug} (công khai), PUT /seller/shop (seller sửa, slug giữ nguyên).
- **Vì sao:** Nền người bán marketplace. 1 tài khoản 1 shop, vẫn mua được (gộp).
- **File đụng:** migration create_shops, Shop, User, SellerMiddleware, bootstrap/app.php,
  Api/ShopController, routes/api.php
- **Còn treo:** T7 (vá IDOR) chưa làm — nhảy T2 theo yêu cầu. Route mới để /api (chưa /v1),
  T8 sẽ gom hết sang /api/v1.

## 2026-07-18 — P0/T2: test tự động + fix 2 bug
- **Làm gì:** Viết `tests/Feature/ShopTest.php` (6 case: mở shop, chặn 2 shop, slug tự tăng,
  xem công khai, seller sửa giữ slug, non-seller 403). Chạy pass 6/6. Bắt 2 bug:
  (1) response shop `status:null` vì model chưa refresh sau create → thêm `$shop->refresh()`.
  (2) UserFactory không set role/status → instance null → thêm role/status vào factory.
- **Vì sao:** User không quen test curl → dùng test tự động (`php artisan test`), sqlite riêng.
- **File đụng:** tests/Feature/ShopTest.php (mới), Api/ShopController, database/factories/UserFactory
- **Thêm:** Xóa test mẫu Laravel (ExampleTest Feature+Unit) — nó giả định `/` trả 200,
  nhưng ta đã đổi `/` thành redirect (302). Test suite giờ chỉ còn ShopTest, 6/6 pass.

## 2026-07-18 — P0/T7: vá bảo mật updateProfile (3 lỗ)
- **Làm gì:** `MemberController@updateProfile`: (1) bỏ dùng `$id` URL, dùng `auth()->user()`
  → chống IDOR; (2) thay `$request->all()` bằng validate whitelist → chống leo quyền
  (gửi role=admin không ăn); (3) `Auth` chỉ trả field an toàn, bỏ password. Xóa import
  Intervention Image v2 (facade) thừa. Route giữ nguyên `/user/update/{id}` (không phá frontend),
  id bị bỏ qua. Token vẫn trả (frontend cần) — đánh dấu ponytail bỏ khi dọn frontend.
- **Vì sao:** 3 lỗ bảo mật thật: chiếm tài khoản, leo quyền admin, rò password hash.
- **Verify:** test 3 case (IDOR, leo quyền, email trùng) pass 3/3 → đã xóa test.
- **File đụng:** Api/MemberController
- **Quy tắc mới:** test xong pass thì xóa (CLAUDE.md #7).

## 2026-07-18 — P0/T3: danh mục cây + hoa hồng
- **Làm gì:** Migration categories +`parent_id`(self FK nullOnDelete) +`slug` unique
  +`commission_rate`(decimal 5,2 default 0). Category model: parent/children/childrenRecursive
  (đệ quy dựng cây), slug tự sinh khi tạo (booted creating), cast commission decimal:2.
  Api/CategoryController@index GET /api/categories trả cây. Admin CategoryController store/update
  nhận parent_id + commission_rate (coerce null→0). Blade create/edit: dropdown cha + ô hoa hồng.
- **Vì sao:** Danh mục 2 tầng (quần áo/đồ ăn...) + hoa hồng theo ngành cho bộ máy phí (P1).
- **Verify:** test cây đệ quy + slug tự tăng + commission — pass 3/3, đã xóa.
- **File đụng:** create_categories migration, Category, Api/CategoryController, Admin/CategoryController,
  category create+edit blade, routes/api.php

## 2026-07-18 — P0/T4 (gộp T5): products viết lại + variants + options + ảnh
- **Làm gì:** Rewrite toàn bộ module product sang marketplace.
  - Migration: đổi shops → 2026_01_27 (chạy trước products để FK). products: user_id→shop_id,
    +slug/description/is_active/sold_count/view_count/rating_avg/softDeletes; BỎ price/sale/
    sale_price/company/image/status (giá+kho dời xuống variant). Thêm bảng product_images,
    product_options, product_variants.
  - Models: Products (rewrite: SoftDeletes, slug auto, appends price_min/price_max từ variants,
    quan hệ shop/category/brand/images/variants/options — FK chỉ định 'product_id' vì tên model
    'Products' số nhiều làm Eloquent đoán sai). ProductImage/Variant/Option mới. Shop.products().
  - Api/ProductController rewrite hết: product/detail/search/advancedSearch/filterPrice (lọc giá
    qua whereHas variants), myProduct/getProduct/addProduct/updateProduct/deleteProduct
    (shop-scoped, transaction, variants+options+ảnh; soft delete). productCart tạm dùng price_min
    (đổi theo variant ở T6).
  - Routes: nhóm quản lý sản phẩm bọc middleware 'seller'.
- **Vì sao:** T4 bỏ price khỏi products bắt buộc có variant → gộp T5. Sàn cần 1 SP nhiều phân loại.
- **Verify:** test tạo SP có variant (price_min/max), non-seller 403, ownership 403, list khoảng giá
  — pass 4/4, đã xóa. (Fix dọc đường: FK products_id→product_id.)
- **File đụng:** 4 migration (shops rename + products rewrite + images/options/variants),
  Products/ProductImage/ProductVariant/ProductOption/Shop models, Api/ProductController, routes/api.php
- **Nợ (admin-track):** admin blade product index/edit hiển thị thiếu (field cũ) → rewrite sau P0.

## 2026-07-18 — P0/T6: giỏ hàng server-side
- **Làm gì:** Bảng `carts` (1/user) + `cart_items` (variant_id, qty, unique[cart,variant]).
  Models Cart/CartItem (CartItem.variant FK chỉ định 'variant_id'). Api/CartController:
  GET/POST(add)/PUT(update)/DELETE(remove) /api/cart. Giá LUÔN từ DB (endpoint chỉ nhận
  variant_id+qty, bỏ qua giá client), chặn qty>stock (422), gộp variant trùng, ownership
  item (chống IDOR). Route trong nhóm auth:sanctum.
- **Vì sao:** Giỏ cũ chỉ localStorage + tin giá client (lỗ price-tampering). Server-side + variant.
- **Verify:** test giá-từ-DB, bỏ-giá-client, chặn-tồn-kho, gộp-trùng, ownership — pass 5/5, đã xóa.
- **File đụng:** migration carts, Cart, CartItem, Api/CartController, routes/api.php
- **Ghi chú:** endpoint cũ /product/cart (productCart) vẫn còn cho frontend cũ — thay hẳn khi dọn frontend.

## 2026-07-18 — Seeder admin + đổi cách migration
- **Làm gì:** DatabaseSeeder chỉ seed 1 admin (admin@test.com/123456, updateOrCreate idempotent),
  bỏ CategorySeeder/BrandSeeder khỏi run (data rác "truyện tranh" + CategorySeeder dùng raw insert
  → không sinh slug → vỡ). Giờ `migrate:fresh --seed` = reset + có admin, khỏi tinker tay.
- **Vì sao:** User ngại tạo admin lại mỗi lần fresh. Lỗi migrate: do đã đổi tên+sửa create cũ
  (shops rename, products/categories sửa) → plain migrate xung đột "shops already exists".
- **Quyết định:** từ P1 trở đi ưu tiên MIGRATION MỚI (alter) thay vì sửa create cũ → chỉ cần
  `php artisan migrate`, giữ data, khỏi fresh (đã ghi CLAUDE.md #8).
- **File đụng:** database/seeders/DatabaseSeeder.php

## 2026-07-18 — P0/T8: API Resources + /api/v1 → P0 HOÀN TẤT
- **Làm gì:** apiPrefix 'api/v1' (bootstrap/app.php) → mọi route API giờ /api/v1/*. Tạo Resource
  UserResource (ẩn password/remember_token/timestamp), ShopResource, CategoryResource (children
  đệ quy), ProductResource (price_min/max, images/variants/options whenLoaded). Áp: Auth
  register/login (UserResource), Product product()/detail(), Shop store/show/update, Category index.
  Search/paginate/seller-CRUD giữ raw (đã có price_min qua $appends; giữ pagination meta) —
  có thể áp Resource dần.
- **Vì sao:** Output curate nhất quán + versioning production. (Field nhạy cảm đã ẩn từ T1 qua $hidden.)
- **Verify:** test /v1 áp dụng (/api trần 404), login không lộ password, product resource gọn
  (có price_min, bỏ created_at) — pass 3/3, đã xóa.
- **File đụng:** bootstrap/app.php, 4 Resource mới, Api Auth/Product/Shop/Category controllers.
- **⚠️ FRONTEND VỠ:** React gọi /api/... → giờ /api/v1/... → 404. Cần đổi base URL khi dọn frontend
  (đằng nào React cũng phải rewrite cho schema marketplace: shop/variant).

## ✅ P0 HOÀN TẤT (T1–T8)
Vai trò (role) · shops + seller · danh mục cây + hoa hồng · products+variants+options+ảnh ·
giỏ server · vá IDOR+leo-quyền · API Resources + /api/v1 · seeder admin.
Tiếp theo: P1 (orders/shop_orders/order_items + ví + bộ máy phí). Nhớ: P1 dùng migration MỚI (alter),
chỉ `php artisan migrate`, khỏi fresh.

## 2026-07-18 — Ghi định hướng P5 (realtime) + P6 (AI) vào ROADMAP
- **Làm gì:** Thêm P5 (chat/thông báo realtime — Reverb) và P6 (AI: recommendation, semantic
  search, seller content-gen, fraud...) vào ROADMAP dưới mục "Định hướng tương lai — CHƯA làm".
- **Vì sao:** User hỏi sao roadmap không có AI/realtime. Chúng là lớp trên nền commerce + cần
  traffic/data → đánh dấu định hướng, làm sau P1–P4. Không làm giờ (YAGNI).
- **File đụng:** ai-workspace/ROADMAP.md

## 2026-07-18 — Lên plan P1 (đơn hàng & lõi tiền)
- **Làm gì:** Chia P1 thành 6 task (schema đơn+tiền → checkout → phí → ví → state machine → query).
  Chốt giả định: VNPay=P2 (P1 mark-paid tay), trừ kho lúc đặt, escrow, ship=0. Vá 3 bug P0 còn lại
  ở T2 (giá từ DB, đơn thật, kho atomic). Export file plan.
- **Vì sao:** Plan trước khi code (như P0).
- **File đụng:** ai-workspace/plans/p1-orders-money-2026-07-18.md (mới)

## 2026-07-18 — P1/T1: schema đơn + tiền (migrations + models)
- **Làm gì:** 2 migration MỚI (bảng mới hết → chỉ `migrate`): orders/shop_orders/order_items;
  fee_settings/shop_order_fees/seller_wallets/wallet_ledger. 7 model + quan hệ. order_items snapshot
  name+unit_price; product_id/variant_id nullable nullOnDelete (giữ lịch sử đơn khi SP/variant bị
  xóa/sửa). FeeSetting::current() (firstOrCreate 1 dòng). FK chỉ định rõ ('product_id','variant_id',
  'buyer_id') do model số nhiều/khác tên.
- **Vì sao:** Nền dữ liệu đơn + escrow + hoa hồng cho P1.
- **Verify:** test order→shop_order→item, ví+ledger+fee, FeeSetting::current — pass 3/3, đã xóa.
  (Fix: tạo lại tests/Unit/.gitkeep — phpunit cần thư mục.)
- **File đụng:** 2 migration (orders, wallet+fee), 7 model (Order/ShopOrder/OrderItem/FeeSetting/
  ShopOrderFee/SellerWallet/WalletLedger).
- **Nợ:** T4 updateProduct hard-delete variants → order_items.variant_id thành null (snapshot vẫn
  giữ). Sau nên soft-delete/không-xóa variant đã có đơn.

## 2026-07-18 — P1/T2: checkout (đặt hàng) — VÁ 3 BUG P0 CÒN LẠI
- **Làm gì:** Rewrite Api/CheckoutController. Từ giỏ server → trong DB transaction: khóa variant
  (lockForUpdate) → kiểm+trừ kho atomic (chống oversell) → tạo order + tách shop_orders theo shop
  + order_items (snapshot name+giá). **Giá lấy TỪ DB** (bỏ giá client). grand_total tính server.
  Dọn giỏ. payment_status=pending (VNPay ở P2). Bỏ History/Mail cũ.
- **Vì sao:** 3 bug P0 sống trong checkout: giá client (price-tampering), đơn giả (chỉ History),
  không trừ kho. Giờ vá hết.
- **Verify:** test tách-đơn-đa-shop + trừ kho, giá-từ-DB, oversell→422+rollback (kho không trừ,
  đơn không tạo), giỏ trống→400 — pass 4/4, đã xóa.
- **File đụng:** Api/CheckoutController (route /api/v1/checkout sẵn có).

## 2026-07-18 — P1/T3: bộ máy phí (FeeCalculator)
- **Làm gì:** Service `App\Services\FeeCalculator` bóc phí 1 shop_order: commission theo
  category.commission_rate từng item + payment/tech (% trên subtotal) + infra (cố định) →
  platform_total, seller_earning → ghi shop_order_fees (updateOrCreate). FeeSetting::current()
  default Shopee VN (payment 5%, tech 5%, infra 3000đ). Admin-edit fee_settings = admin-track (skip).
- **Vì sao:** Tính hoa hồng/phí sàn cho escrow (T5 gọi khi đơn completed).
- **Verify:** test khớp ví dụ design doc (đơn 500k, hoa hồng 4% → seller 427k), gọi lại không
  tạo trùng — pass 2/2, đã xóa.
- **File đụng:** app/Services/FeeCalculator.php (mới), app/Models/FeeSetting.php.

## 2026-07-18 — P1/T4: ví + sổ cái (WalletService)
- **Làm gì:** Service `App\Services\WalletService`: apply(shop,type,amount,ref) cộng/trừ
  `available` + ghi 1 dòng wallet_ledger (balance_after), khóa ví lockForUpdate chống race.
  Tiện: creditSale (cộng khi completed), debitPayout (trừ khi rút). `pending` để dành escrow P2.
- **Vì sao:** Số dư seller = sổ cái bút toán bất biến, đối soát được.
- **Verify:** cộng dồn + balance_after đúng, rút trừ available (bút toán âm) — pass 2/2, đã xóa.
- **File đụng:** app/Services/WalletService.php (mới).

## 2026-07-18 — P1/T5: vòng đời đơn (state machine)
- **Làm gì:** Api/OrderController: seller confirm (pending→confirmed), ship (confirmed→shipping);
  buyer received (shipping→completed → FeeCalculator + WalletService.creditSale, trong transaction),
  cancel (pending/confirmed → cancelled + hoàn kho). Guard: seller chỉ đơn shop mình, buyer chỉ đơn
  mình; transition sai → 422. Routes: seller trong nhóm 'seller', buyer trong auth:sanctum.
- **Vì sao:** Nối T2+T3+T4 — hoàn tất đơn thì bóc phí + cộng ví seller (escrow release); hủy hoàn kho.
- **Verify:** confirm/ship, transition sai 422, seller khác 403, received→phí+ví (seller_earning
  427k vào available), hủy hoàn kho, không hủy sau ship — pass 6/6, đã xóa.
- **File đụng:** Api/OrderController (mới), routes/api.php.

## 2026-07-18 — P1/T6: endpoint xem/quản đơn + Resources → P1 HOÀN TẤT
- **Làm gì:** OrderController thêm myOrders (buyer, đơn mình), show (buyer, chi tiết, ownership),
  sellerOrders (seller, shop_order của shop mình). Resources: OrderResource, ShopOrderResource
  (items + fee + receiver whenLoaded), OrderItemResource. Routes GET /orders, /orders/{order},
  /seller/orders.
- **Vì sao:** Buyer/seller cần xem đơn; output curate nhất quán.
- **Verify:** buyer chỉ thấy đơn mình + resource shape, buyer không xem đơn người khác (403),
  seller chỉ thấy đơn shop mình — pass 3/3, đã xóa.
- **File đụng:** Api/OrderController, 3 Resource mới, routes/api.php.

## ✅ P1 HOÀN TẤT (T1–T6)
Schema đơn+tiền · checkout (giá DB, trừ kho atomic, tách shop) · FeeCalculator · WalletService+ledger ·
state machine (confirm/ship/received/cancel, completed→phí+ví, hủy→hoàn kho) · endpoint xem đơn.
Vá xong cả 4 lỗi chặn P0. Tiếp: P2 (VNPay + escrow + payout).

## 2026-07-18 — Lên plan P2 (thanh toán ký quỹ)
- **Làm gì:** Chia P2 thành 6 task (payments+VNPay URL → callback/IPN → escrow hold → release+COD
  → refund → payout). Chốt giả định A-E (VNPay creds user cấp, refund nội bộ, COD đơn giản, chặn
  ship khi chưa paid, escrow pending→available). Export file plan.
- **Vì sao:** Plan trước khi code.
- **File đụng:** ai-workspace/plans/p2-payment-escrow-2026-07-18.md (mới)
- **Sửa plan:** User yêu cầu 2 kiểu TT như Shopee. COD thành first-class (không còn "đơn giản"):
  COD tiền vẫn qua sàn (escrow), `paid` lúc seller xác nhận `delivered` (thay shipper). Hợp nhất
  money model: sự kiện paid → phí+hold(pending); completed → release(available). State machine
  thêm bước `delivered`. T3 = lõi markOrderPaid dùng chung cho VNPay(callback) + COD(delivered).

## 2026-07-18 — P2/T1: payments + VnpayService (tạo URL)
- **Làm gì:** Migration MỚI `payments`(order_id, gateway, amount, gateway_txn_id, status, raw json).
  Payment model. config/vnpay.php + .env (VNP_TMN_CODE/HASH_SECRET/URL/RETURN_URL placeholder).
  VnpayService: createPaymentUrl (sort param + HMAC-SHA512) + validSignature (verify callback).
  Api/PaymentController@pay: buyer đơn vnpay chưa paid → tạo payment(pending) + trả pay_url.
  Route POST /orders/{order}/pay.
- **Vì sao:** Nền thanh toán online VNPay.
- **Verify:** URL có chữ ký + verify roundtrip đúng, chữ ký sai từ chối, pay ra URL, COD 422,
  đơn người khác 403 — pass 5/5, đã xóa.
- **File đụng:** migration payments, Payment, config/vnpay.php, .env, VnpayService, PaymentController,
  routes/api.php.
- **Cần user:** đăng ký VNPay sandbox điền VNP_TMN_CODE + VNP_HASH_SECRET để chạy thật.
- **Update:** user đã đăng ký sandbox, creds cắm .env (TMN 4NQX747S). Link đúng: cổng
  sandbox.vnpayment.vn/paymentv2/vpcpay.html, đăng ký /devreg/, admin /merchantv2/.

## 2026-07-18 — P2/T2: callback/IPN VNPay → mark paid
- **Làm gì:** PaymentService.handleVnpayCallback (dùng chung return+IPN): verify chữ ký → tìm
  payment theo vnp_TxnRef → đối chiếu số tiền → idempotent (đã success = RspCode 02) → code 00
  thì markPaid (payment success + order paid; T3 sẽ thêm fee+hold), khác thì failed. Trả RspCode
  chuẩn VNPay. PaymentController: vnpayReturn (JSON cho buyer) + vnpayIpn (RspCode). Route public.
- **Vì sao:** Nhận kết quả TT, nguồn sự thật là IPN.
- **Verify:** mark paid, chữ ký sai 97, replay idempotent 02, sai tiền 04, TT thất bại không paid
  — pass 5/5, đã xóa.
- **File đụng:** PaymentService (mới), PaymentController, routes/api.php.
- **IPN thật:** cần ngrok cho local (VNPay server gọi) — khai báo IPN URL ở merchantv2 khi test e2e.

## 2026-07-18 — P2/T3: escrow lõi (hold + settleOrderPaid)
- **Làm gì:** WalletService: `hold` (cộng pending), `release` (pending→available), mỗi cái ghi ledger.
  PaymentService.settleOrderPaid(order) [dùng chung VNPay+COD]: idempotent (đã paid bỏ qua) → set
  paid → mỗi shop_order FeeCalculator + hold(seller_earning vào pending). markPaid (VNPay) gọi
  settleOrderPaid. OrderController.ship chặn: VNPay chưa paid → 422 (COD giao trước).
- **Vì sao:** Escrow — sàn giữ tiền (pending) khi paid, nhả khi completed (T4).
- **Verify:** paid→pending 427k + fee, idempotent, VNPay chưa paid chặn ship, paid ship được,
  COD ship không cần paid — pass 5/5, đã xóa.
- **File đụng:** WalletService, PaymentService, OrderController.

## 2026-07-18 — Đổi rule test + backfill 14 file test
- **Làm gì:** Rule đổi: code xong → VIẾT test ở tests/Feature + GIỮ (không xóa nữa), cover hết
  nhánh lỗi. Dựng lại 14 file test đã xóa (P0-P2): Shop, ProfileSecurity, Category, ProductCatalog,
  Cart, OrderSchema, Checkout, FeeCalculator, WalletService, OrderLifecycle, OrderQuery, VnpayCreate,
  VnpayCallback, EscrowHold. Full suite: 73 pass, 148 assertions.
- **Vì sao:** User muốn có lưới regression (money code không thể chạy trần).
- **File đụng:** tests/Feature/*.php (14 file), CLAUDE.md #7.
- **Lưu ý:** OrderLifecycleTest.received hiện test credit thẳng (P1 behavior) — T4 sẽ đổi sang
  escrow release, cập nhật test đó khi làm T4.

## 2026-07-18 — P2/T4: deliver + received release + COD escrow
- **Làm gì:** State machine thêm `deliver` (shipping→delivered, seller). COD: deliver → holdShopOrder
  (thu tiền khi giao, per shop_order). `received` đổi: delivered→completed → releaseShopOrder
  (pending→available), thay logic credit-thẳng của P1. PaymentService tách holdShopOrder +
  releaseShopOrder; settleOrderPaid (VNPay) dùng holdShopOrder. OrderController bỏ import
  FeeCalculator/WalletService, dùng PaymentService.
  - Assumption: COD "paid" per-shop_order (shipper thu từng gói); VNPay paid cả đơn upfront.
    Idempotency = chốt transition (mỗi bước 1 lần).
- **Vì sao:** Hợp nhất escrow — cả VNPay lẫn COD: paid→hold pending, received→release available.
- **Verify:** luồng đầy đủ confirm→ship→deliver→received; COD deliver giữ pending→received nhả
  available; VNPay không hold 2 lần; received trước delivered 422; guards. Full suite 75 pass.
- **File đụng:** PaymentService, OrderController, routes/api.php; tests OrderLifecycle (rewrite) +
  EscrowRelease (mới).

## 2026-07-18 — P2/T5: hoàn tiền (refund)
- **Làm gì:** WalletService.refundHold (đảo pending, ledger 'refund'). PaymentService.refundShopOrder
  (nếu đã hold → refundHold). OrderController.cancel: giữ guard [pending,confirmed] (không đụng
  "không hủy sau ship"), thêm: nếu shop_order.fee (đã giữ tiền, VNPay trả trước) → refund + đánh
  dấu order.payment_status='refunded'; COD pre-ship chưa hold → hủy thường. Hoàn kho như cũ.
- **Vì sao:** Đơn VNPay đã trả mà hủy trước giao → phải hoàn tiền (đảo escrow).
- **Bug test bắt:** enum payment_status thiếu 'refunded' → CHECK constraint fail → thêm vào
  migration create_orders. **User cần migrate:fresh** (sửa create migration đã chạy).
- **Verify:** VNPay đã trả hủy → pending đảo 0 + refunded + hoàn kho + ledger refund; COD chưa
  hold hủy → thường (không refund). Full suite 77 pass.
- **File đụng:** WalletService, PaymentService, OrderController, create_orders migration; test RefundTest (mới).


## 2026-12-11 — Dọn rác UI (React + admin blade)
- **Làm gì:** Gỡ toàn bộ UI giả/tĩnh/template, giữ UI có gọi API thật.
  - Repo: xóa `backend/frontend/` (HTML template tĩnh), `backend/nice-admin-lite-master/` (source template),
    `backend/shoppe` (sqlite cũ 4 bảng, không dùng), `backend/public/frontend/` (asset blade client đã bỏ),
    toolchain Vite backend không dùng (`resources/js|sass|css`, `vite.config.js`, `package*.json`), `public/ckfinder/samples`.
  - Ảnh giả: hết ảnh template React (`frontend/public/frontend/images`, chỉ giữ `searchicon.png` cho CSS ô tìm kiếm),
    logo/favicon/manifest CRA, ảnh template admin (users/*, logo, demo, favicon), lib chart dashboard (chartist, sparkline, moment).
  - React: bỏ `MenuLeft` (danh mục/brand/price range giả), footer giả, top bar liên hệ/social giả, menu link chết,
    Wishlist giả, Eco Tax + "Shipping Free" giả ở Cart, tab Company/Tag/Reviews giả ở ProductDetail, field `company` không tồn tại,
    trang `/loginandregister`, `List_comment.js` (không dùng), Redux (không được mount), boilerplate CRA, `test.php` (phpinfo!).
    Gỡ deps không dùng: redux/toolkit/react-redux, bootstrap/react-bootstrap, react-star-rating, testing-library, web-vitals.
  - Admin: dashboard giả (số liệu/comment/thời tiết bịa) → 4 số đếm thật (users/shops/products/orders). Menu bỏ
    Form Basic/Table/Icon/Blank/404. Header bỏ search giả + avatar giả, hiện tên admin. Profile bỏ map Ahmedabad + social.
    Bỏ "Purchase History" (bảng `history` không còn code ghi, đã thay bằng orders): controller/model/view/route/migration.
    Bỏ `MailNotify` + `emails/*` (không ai gọi).
- **Vì sao:** User yêu cầu giao diện thật trước, thiếu bổ sung dần.
- **Verify:** `php artisan test` 77 pass; blade compile + render dashboard/login OK; eslint (no-undef, import/no-unresolved) sạch.
- **Cần user:** `npm install` trong `frontend/` (package.json đổi). Bảng `history` còn trong DB tới lần `migrate:fresh` sau.
- **Còn tồn (chưa làm, ngoài phạm vi dọn):** React vẫn gọi API kiểu cũ (`item.price`, `item.image` JSON, giỏ localStorage,
  checkout `name/phone`) trong khi backend đã sang `price_min`/`images`/variant/giỏ server/checkout mới → phần lớn trang
  sản phẩm/giỏ/checkout đang hiển thị sai. Admin product index/edit vẫn dùng `image` JSON + `user` (đã có trong ROADMAP admin-track).

## 2026-12-11 — Reset data về từ đầu (bỏ ảnh test + seed rác)
- **Làm gì:** Xóa `backend/public/upload/` (50 ảnh test upload lúc dev, đang bị track git). `.gitignore` thêm
  `/public/upload` (ảnh sản phẩm; `/public/uploads` = avatar + CKFinder đã ignore sẵn). Xóa seeder rác không ai gọi
  (Blog '1111111', Brand, Category 'phim'). DatabaseSeeder gọi CountrySeeder (idempotent, updateOrInsert) + admin.
  Code upload tự `mkdir` thư mục nên không cần giữ folder rỗng.
- **Vì sao:** User: coi data trước là rác, làm lại từ đầu.
- **Verify:** test mới DatabaseSeederTest (seed 2 lần: 1 admin, 8 countries, 0 product). Full suite 78 pass.
- **File đụng:** .gitignore, database/seeders/*, tests/Feature/DatabaseSeederTest.php.
- **Cần user:** `php artisan migrate:fresh --seed` (xóa sạch DB, tạo lại; product cũ trỏ ảnh đã xóa).
  Danh mục/brand = admin tự tạo qua admin UI.

## 2026-12-11 — Admin blade: làm lại toàn bộ giao diện + màn shop/đơn/sản phẩm mới
- **Làm gì:** Bỏ template Nice Admin (xóa `public/admin/assets`, `public/admin/dist`), thay bằng CSS tự viết
  `public/admin/admin.css` (design system chung với storefront: ink/jade/marigold/lacquer, Bricolage Grotesque +
  Be Vietnam Pro). Layout mới (sidebar ink, topbar, flash, hộp xác nhận `<dialog>`, footer "kieuxuanloc 2026"),
  trang login riêng. Màn mới: Gian hàng (lọc trạng thái, duyệt pending→active, mở lại, tạm khóa), Đơn hàng
  (chỉ xem: danh sách + chi tiết item/phí/giao dịch), Sản phẩm viết lại theo shop+variant (lọc, xem chi tiết
  variant/ảnh, ẩn/hiện `is_active`, xóa mềm; bỏ màn sửa — admin không sửa giá). Dashboard số liệu thật.
  Ngành hàng hiển thị dạng cây + hoa hồng. Người dùng: tìm/lọc vai trò-trạng thái, sửa có trạng thái khóa.
- **Đổi hành vi:** route xóa (user/blog/category/brand) từ GET sang DELETE (chống CSRF); chặn xóa danh mục/
  thương hiệu còn sản phẩm (FK cascade sẽ xóa cứng sản phẩm của seller); chặn chọn con cháu làm danh mục cha
  (vòng lặp cây); admin không tự hạ quyền/tự khóa; sửa user validate email unique + giữ phone/address (form cũ
  thiếu 2 field nên lưu là mất). Thêm quan hệ `Order::payments()`.
- **Verify:** tests/Feature/AdminPanelTest.php (35 test: mọi màn GET render 200, 403 non-admin, 404, trạng thái
  sai, chặn xóa...). Full suite pass.
- **File đụng:** routes/web.php, app/Http/Controllers/Admin/*, app/Models/Order.php, resources/views/admin/**,
  resources/views/auth/login.blade.php, public/admin/admin.css.
- **Cần user:** không cần migrate. Chạy `php artisan view:clear` nếu thấy view cũ.

## 2026-12-11 — Viết lại storefront React (frontend/) nối API /api/v1
- **Làm gì:** Xóa toàn bộ frontend cũ (src/Component, src/Context, public/frontend/* bootstrap/fontawesome). Viết mới:
  src/api.js (axios 1 chỗ base URL + bearer token), src/store.js (user/shop/giỏ server/danh mục),
  src/components/{Layout,ui}.js, src/pages/* (trang chủ, tìm kiếm + lọc, chi tiết SP + chọn phân loại, gian hàng,
  giỏ theo shop, đặt hàng COD/VNPay, trang VNPay trả về, đơn mua + hủy/đã nhận, đăng nhập/đăng ký/quên/đặt lại
  mật khẩu, tài khoản, kênh người bán: mở shop, sản phẩm thêm/sửa/xóa với option+variant+ảnh, đơn shop
  xác nhận/giao/đã giao, sửa shop; blog + bình luận + chấm sao; 404). CSS thuần src/styles/app.css theo design system chung.
- **Backend (nhỏ):** `GET /me` (user + shop); advanced-search thêm `shop_id`, `per_page` (1–48), lọc danh mục cha gồm
  con cháu; giỏ trả `product.shop`; đơn trả `shop_orders.*.shop`; bình luận blog lấy danh tính từ token (trước đây
  tin `id_user` client → mạo danh được) + validate; chấm sao validate 1–5 + 404 blog.
- **Verify:** tests/Feature/StorefrontApiTest.php (12 test). Full suite pass. `CI=true npm run build` sạch, eslint sạch.
- **File đụng:** frontend/**, backend/routes/api.php, Api/{Member,Product,Cart,Order,Blog}Controller.php,
  Resources/ShopOrderResource.php, tests/Feature/StorefrontApiTest.php.
- **Cần user:** không migrate. Đặt `VNP_RETURN_URL=http://localhost:3000/payment/vnpay-return` trong backend .env
  để VNPay quay về trang React.

## 2026-12-11 — Bỏ CKFinder; trình soạn thảo Quill 2 + upload ảnh hiện đại (admin + React)
- **Làm gì:**
  - Xóa `backend/public/ckfinder` (CKFinder lỗi thời + connector cho upload KHÔNG cần đăng nhập — lỗ bảo mật) và CKEditor 4.
  - BE: `EditorUploadController` (invokable) dùng chung: `POST /admin/upload/image` (web, admin, name `admin.upload.image`)
    + `POST /api/v1/uploads/image` (sanctum + seller). Validate ảnh jpg/png/webp/gif ≤ 5 MB, tên = uuid + đuôi đoán
    từ nội dung (không tin tên client), lưu `public/uploads/editor/YYYY/MM` (gitignore sẵn), throttle 60/phút.
    Trả `{path, url}` (201).
  - Admin blog form: Quill 2 (CDN jsdelivr) thay CKEditor; ảnh chọn/kéo thả/dán → upload server (không base64 vào DB);
    ảnh bìa = chọn file → upload → lưu path. Layout admin thêm `@stack('styles')`.
  - React: `components/RichEditor.js` (Quill 2, cùng cơ chế upload qua API seller), dùng cho mô tả sản phẩm ở
    form người bán, lazy-load (chỉ tải khi mở form). Render HTML qua `safeHtml` (DOMPurify) ở trang sản phẩm + blog;
    mô tả text thuần cũ vẫn hiển thị (giữ xuống dòng). Admin product show vẫn `strip_tags` (an toàn).
  - Deps mới frontend: `quill`, `dompurify` (user cho phép AI chạy `npm install`).
- **Vì sao:** User yêu cầu bỏ CKFinder, dùng upload ảnh + soạn văn bản hiện đại cả 2 bên.
- **Verify:** `EditorUploadTest` 6 test (admin ok, tên file không lấy từ client, file .php 422, > 5 MB 422, user thường 403,
  khách 401, seller API ok, user chưa có shop 403). Full suite 131 pass; blade compile OK; `CI=true npm run build` OK.
- **Chưa kiểm:** chạy thật trên trình duyệt (cổng 8000 đang bị app khác chiếm).
- **File đụng:** app/Http/Controllers/EditorUploadController.php, routes/web.php, routes/api.php,
  resources/views/admin/blog/form.blade.php, resources/views/admin/layouts/app.blade.php, tests/Feature/EditorUploadTest.php,
  frontend/src/components/RichEditor.js, src/api.js, src/pages/{Product,Blog}.js, src/pages/seller/ProductForm.js,
  src/styles/app.css, package.json (+lock).

## 2026-12-14 — Sửa lỗi màn trắng React
- **Làm gì:** `Layout.js`: `useEffect(() => window.scrollTo(0, 0))` trả Promise trên Chrome mới → React gọi như hàm
  cleanup → "destroy is not a function", sập cả trang. Thêm ngoặc `{ }` để effect không trả gì (Product.js sửa cùng kiểu).
  CSS: bỏ thanh cuộn dọc thừa ở `.tabs` (React + admin), chữ đoạn văn trong editor không còn bị xám.
- **Vì sao:** User mở React thấy màn trắng. Build + lint không bắt được lỗi runtime này.
- **Verify:** Mở từng route React (khách/buyer/seller) + các trang admin bằng Chrome headless với backend tạm (sqlite riêng):
  không trang trắng, không exception; dán ảnh trong editor, lưu sản phẩm, đăng blog kèm ảnh OK.
- **File đụng:** frontend/src/components/Layout.js, src/pages/Product.js, src/styles/app.css, backend/public/admin/admin.css.

## 2026-12-14 — Vá lỗ hổng avatar (ghi file .php công khai)
- **Làm gì:** `POST /register` không nhận avatar nữa. `POST /user/update` : đuôi file lấy từ nội dung ảnh (jpg/png/webp),
  tên UUID, vẽ lại ảnh, giới hạn ~5 MB và 25 triệu điểm ảnh, ảnh sai → 422, chỉ xóa avatar cũ sau khi lưu ảnh mới.
- **Vì sao:** Trước đây đuôi file lấy từ chuỗi client khai (`data:image/php`) → người lạ ghi được file .php vào `public/`.
- **Verify:** `AvatarSecurityTest` 5 test.
- **File đụng:** Api/AuthController, Api/MemberController, tests/Feature/AvatarSecurityTest.php, frontend/src/pages/Auth.js (bỏ GIF).
- **Audit bảo mật toàn dự án:** đã báo user, CHƯA sửa (chờ user chọn mục).

## 2026-12-25 — Đổi cổng backend mặc định 8000 → 9000
- **Làm gì:** Giá trị mặc định trong `frontend/src/api.js`, `config/sanctum.php` (stateful), `config/vnpay.php` (return_url) đổi sang 9000.
- **Vì sao:** Cổng 8000 trên máy user bị app khác chiếm.
- **Cần user:** `.env` backend `APP_URL=http://127.0.0.1:9000`; `frontend/.env.local` nếu có `REACT_APP_API_ORIGIN` thì đổi sang 9000;
  chạy `php artisan serve --port=9000`.

## 2026-12-25 — Sửa 9 lỗi từ đợt audit 2026-12-14
- **Làm gì:**
  1. Trang VNPay trả về: kết quả lấy từ trạng thái giao dịch, không theo RspCode (khách bấm Hủy từng báo "thành công";
     IPN về trước thì báo "chưa hoàn tất").
  2. Xử lý trùng khi đồng thời: callback VNPay khóa dòng payment; `settleOrderPaid` khóa + đọc lại đơn; mọi bước
     chuyển trạng thái shop_order qua `OrderController::transition()` (khóa order → shop_order, đọc lại, kiểm, ghi).
     Checkout khóa giỏ (bấm đặt 2 lần không ra 2 đơn), khóa variant theo thứ tự id.
  3. Hủy 1 shop trong đơn nhiều shop: chỉ đơn 'refunded' khi MỌI gói đã hủy; shop còn lại vẫn giao được.
  4. Trả tiền cho đơn hủy/trả trùng: `pay()` chặn đơn refunded/hủy hết, chỉ thu phần chưa hủy. Tiền về cho đơn không còn
     cần thu → không giữ cho shop, đánh dấu `payments.refund_due` (admin hoàn tay; hiện ở màn chi tiết đơn). Hủy gói đã
     trả cũng đánh dấu.
  5. Hoa hồng chốt lúc đặt (`order_items.commission_rate`). Đơn cũ (null) tra theo danh mục, kể cả sản phẩm xóa mềm.
  6. Tài khoản bị khóa: API login 403 không cấp token; token cũ bị Sanctum từ chối (401); admin khóa user → xóa token;
     admin bị khóa không vào/không đăng nhập được trang admin.
  7. Sửa sản phẩm giữ variant cùng tổ hợp phân loại (khớp `option_values`, không phụ thuộc thứ tự key), chỉ xóa tổ hợp bị bỏ.
     Giỏ của khách + liên kết đơn cũ không mất. Form React không cần đổi.
  8. Checkout + thêm giỏ chặn sản phẩm đã xóa / ẩn / shop không active (`ProductVariant::isPurchasable()`).
  9. Login API `throttle:5,1`; token Sanctum hết hạn sau 30 ngày (`SANCTUM_TOKEN_EXPIRATION`, phút).
- **Verify:** test mới `MoneyFlowFixesTest` (18), `AccountSecurityTest` (12), `CatalogPurchaseTest` (16). Sửa helper
  `VnpayCallbackTest`/`VnpayCreateTest` (đơn test phải có gói hàng). Full suite 182 pass. ESLint frontend sạch.
  Giới hạn: SQLite test không chạy 2 request song song thật → mục 2 giả lập bằng bản ghi đọc từ trước.
- **File đụng:** migration mới `2026_12_25_000001_add_commission_snapshot_and_refund_due`, models OrderItem/Payment/
  ProductVariant, Services FeeCalculator/PaymentService, Api Order/Payment/Checkout/Cart/Product/AuthController,
  Admin/UserController, Auth/LoginController, AdminMiddleware, AppServiceProvider, config/sanctum.php, routes/api.php,
  admin/order/show.blade.php, frontend api.js + VnpayReturn.js, 3 test mới + 2 test sửa.
- **Cần user:** `php artisan migrate` (migration MỚI, không fresh). Token cũ quá 30 ngày phải đăng nhập lại.
- **Còn treo:** hoàn tiền VNPay vẫn làm tay (lọc giao dịch `refund_due`); trang chi tiết sản phẩm vẫn hiện sản phẩm bị ẩn;
  nên chạy định kỳ `php artisan sanctum:prune-expired`.
