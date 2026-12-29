#!/usr/bin/env python3
"""画面の通しの試験（playwright が要る）。
  tests/serve_local.sh 18453        → /usr/bin/python3 tests/e2e.py --plain http://127.0.0.1:18453   （試験用の AI）
  tests/serve_local.sh 18454 demo   → /usr/bin/python3 tests/e2e.py --demo http://127.0.0.1:18454"""
import argparse, io, pathlib, re, sys, urllib.request, urllib.error, zipfile
from playwright.sync_api import sync_playwright
A = argparse.ArgumentParser(); A.add_argument("--plain"); A.add_argument("--demo"); A = A.parse_args()
ROOT = pathlib.Path(__file__).resolve().parent.parent; SHOTS = ROOT / "outputs" / "shots"; SHOTS.mkdir(parents=True, exist_ok=True); TMP = ROOT / "outputs" / "e2e_tmp"; TMP.mkdir(exist_ok=True)
UA = "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130 Safari/537.36"; n = [0]; errors = []
def check(t, a, b=True):
    n[0] += 1
    if a != b: errors.append(f"{t}: {str(a)[:300]!r} ≠ {b!r}"); print("  NG", errors[-1], flush=True)
def get(u):
    try:
        with urllib.request.urlopen(urllib.request.Request(u, headers={"User-Agent": UA}), timeout=30) as r: return r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e: return e.code, e.read().decode("utf-8", "replace")
def ctx(b, w=1280, h=900):
    c = b.new_context(viewport={"width": w, "height": h}, locale="ja-JP", user_agent=UA); g = c.new_page(); g.set_default_timeout(15000); g.on("pageerror", lambda e: errors.append(f"JS: {e}")); g.on("dialog", lambda d: d.accept()); return c, g
def press(loc):
    with loc.page.expect_navigation(): loc.click()
def shot(g, name): check(f"{name} 横にはみ出さない", g.evaluate("document.documentElement.scrollWidth <= innerWidth")); g.screenshot(path=str(SHOTS / f"{name}.png"), full_page=True)
def docx():
    w = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'; p = lambda t, s="": "<w:p>" + (f'<w:pPr><w:pStyle w:val="{s}"/></w:pPr>' if s else "") + f"<w:r><w:t>{t}</w:t></w:r></w:p>"
    x = f'<?xml version="1.0" encoding="UTF-8"?><w:document {w}><w:body>{p("手洗い", "Heading1")}{p("30秒洗う。")}<w:p><w:del><w:r><w:delText>消した文</w:delText></w:r></w:del><w:r><w:t>拭く。</w:t></w:r></w:p><w:tbl><w:tr><w:tc>{p("赤")}</w:tc><w:tc>{p("肉")}</w:tc></w:tr></w:tbl></w:body></w:document>'
    f = TMP / "a.docx"
    with zipfile.ZipFile(f, "w", zipfile.ZIP_DEFLATED) as z: z.writestr("[Content_Types].xml", "<x/>"); z.writestr("word/document.xml", x)
    return str(f)

def answer(g, right):
    """正しい（または間違いの）選択肢を押す。試験用の AI の正解は「正しい」で始まる。"""
    press(g.locator("button.ch", has_text=re.compile("^正しい" if right else "^ちがう")).first)

def plain(b, base):
    U = base + "/a/kkenshu.php"; c, g = ctx(b); T = lambda: g.inner_text("body"); g.goto(U); check("最初は登録", "最初の1人" in T()); check("会社の画面は noindex", "noindex" in g.content())
    def first(s): g.goto(U); g.fill("#setup", s); g.fill("#name", "管理 一"); g.fill("#login", "kanri"); g.fill("#pass", "aozora-1234"); press(g.locator("button[name=enter]"))
    first("違う"); check("登録の合言葉", "違います" in T()); first("setup-a"); check("入れた", "研修を作る" in T())
    g.goto(U + "?p=users_bulk"); g.fill("#list", "受講 花子,hanako,駅前店\n受講 太郎,taro,港店\n<b>三</b>,san,港店"); press(g.locator("form button", has_text="足す").last); check("3人", "3人を足しました" in T()); check("名前は文字のまま", "<b>三</b>" in T()); pw = g.locator("code").all_inner_texts(); check("合言葉3つ", len(set(pw)), 3)
    g.goto(U + "?p=users_bulk"); g.fill("#list", "重なり,taro,港店"); press(g.locator("form button", has_text="足す").last); check("同じ名前は断る", "もう使われています" in T())
    g.goto(U + "?p=depts"); g.fill("#newdept", "本部"); press(g.locator("#adddept")); check("部署", g.locator("input[value='本部']").count(), 1)
    # 研修を作る
    g.goto(U + "?p=course_edit"); g.fill("#f_title", "衛生 <i>の</i>研修"); g.fill("#f_due_on", "2027/13/1"); press(g.locator("button[name=save]")); check("無い日付は断る", "2026-04-01 の形" in T()); g.fill("#f_due_on", "2030/4/1"); g.locator("label.c", has_text="港店（全員）").locator("input").check(); press(g.locator("button[name=save]")); check("資料の画面へ", "手順書・規程の文を入れる" in T()); cid = re.search(r"id=(\d+)", g.url)[1]
    g.set_input_files("#file", docx()); g.wait_for_function("document.getElementById('fst').textContent.includes('入れました')"); check("Word から文字", g.input_value("#body"), "# 手洗い\n30秒洗う。\n拭く。\n赤 ／ 肉")
    pg = c.new_page(); pg.set_content('<meta charset="utf-8"><p style="width:420px;font-size:16px">洗ったまな板は、消毒の液に五分つけてから、水でよく流し、乾いた布で拭いて、棚の上の段に立てて置きます。</p><p>・次の行です。</p>'); (TMP / "a.pdf").write_bytes(pg.pdf()); pg.close(); g.set_input_files("#file", str(TMP / "a.pdf")); g.wait_for_function("document.getElementById('fst').textContent.includes('a.pdf')"); check("PDF の折れた行をつなぐ", g.input_value("#body").split("\n")[0].endswith("立てて置きます。")); check("PDF の次の行は分ける", "・次の行です。" in g.input_value("#body").split("\n"))
    (TMP / "x.docx").write_bytes(b"not zip"); g.set_input_files("#file", str(TMP / "x.docx")); g.wait_for_function("document.getElementById('fst').textContent.includes('読めませんでした')"); n[0] += 1
    doc = "# 手洗い\n手は20秒洗う。\n指輪は外す。\n複数正解になる行。\n壊れた返事の行。\n# 火\n火を使う前に換気扇を回す。"; g.fill("#body", ""); press(g.locator("form button", has_text="この文で始める")); check("空は断る", "資料の文を入れて" in T()); g.fill("#body", doc); press(g.locator("form button", has_text="この文で始める")); check("行を選ぶ画面", "出題する行を選ぶ" in T()); check("行は5つ", g.locator(".pick").count(), 5)
    with g.expect_navigation(): g.click("#cand")
    check("AI の候補3つ", g.locator(".tg", has_text="AI の候補").count(), 3); check("候補は勝手に選ばない", g.locator(".pick input:checked").count(), 0)
    for i in range(5): g.locator(".pick input").nth(i).check()
    g.click("#mk"); g.wait_for_function("document.getElementById('mst').dataset.done"); check("4問できて、壊れた1つを知らせる", "4問できました" in g.inner_text("#mst") and "読めませんでした" in g.inner_text("#mst"))
    press(g.locator("#toq")); check("確認待ち4", "確認待ち（4）" in T() or g.locator(".card[id^=q]").count() == 4); check("複数正解に印", g.locator(".note", has_text="も正しいとしました").count(), 1); shot(g, "qs")
    # 承認前は社員に出ない
    c2, h = ctx(b, 390, 800); S = lambda: h.inner_text("body"); h.goto(U); h.fill("#login", "taro"); h.fill("#pass", "machigai-123"); press(h.locator("button[name=enter]")); check("違う合言葉", "違います" in S()); h.fill("#login", "taro"); h.fill("#pass", pw[1]); press(h.locator("button[name=enter]")); check("配信前は出ない", "いま受ける研修はありません" in S()); h.goto(f"{U}?p=learn&id={cid}"); check("番号を打っても出ない", "見つかりません" in S())
    for p in ("courses", "course", "qs", "progress", "csv", "users", "settings", "pick", "q_edit", "version", "depts"): h.goto(f"{U}?p={p}&id={cid}"); check(f"受講者に {p} は出ない", "見つかりません" in S())
    g.goto(f"{U}?p=course&id={cid}"); press(g.locator("button", has_text="配信する")); check("承認が無ければ配信しない", "承認した問題が1つもありません" in T())
    g.goto(f"{U}?p=qs&id={cid}"); q0 = g.locator(".card[id^=q]").first; q0.locator("button", has_text="承認して").click(); g.wait_for_timeout(300); check("見比べた印が無ければ送らない", g.locator(".card[id^=q]").count(), 4)
    for _ in range(3): q = g.locator(".card[id^=q]").filter(has_not=g.locator(".note", has_text="も正しいとしました")).first; q.locator("input[name=seen]").check(); press(q.locator("button", has_text="承認して"))
    check("残り1問", g.locator(".card[id^=q]").count(), 1); g.goto(f"{U}?p=course&id={cid}"); press(g.locator("button", has_text="配信する")); check("配信した", "受ける人の画面に出ています" in T())
    # 受ける
    h.goto(U); check("出た", "全部で 3問" in S()); check("題名は文字のまま", "<i>の</i>" in S()); shot(h, "home_390"); press(h.locator("a", has_text="始める")); check("承認していない問題は教材にも出ない", "複数正解" in h.locator(".card").all_inner_texts().__str__(), False); shot(h, "learn_390"); press(h.locator("a", has_text="確認テストへ")); src = h.content(); check("画面の中に正解の印が無い", "correct" in src or "wrong" in src, False); shot(h, "test_390")
    answer(h, False); check("間違いは元の文へ", "ちがいます" in S() and "元の手順書の文" in S()); shot(h, "wrong_390"); press(h.locator("a", has_text="次へ"))
    for _ in range(3): answer(h, True); check("正解", "正解です" in S()); press(h.locator("a.btn"))
    check("済み", "3問すべてに正解" in S()); shot(h, "done_390"); h.goto(U); check("一覧でも済み", "に済み（第1版）" in S())
    g.goto(f"{U}?p=progress&id={cid}"); check("進み具合", "1／2人" in T()); check("間違いの多い問題", "1／1人" in T()); check("名前の横に間違いの数を出さない", "1問" in g.locator("tr", has_text="受講 太郎").inner_text(), False); shot(g, "progress")
    csv = c.request.get(f"{U}?p=csv&id={cid}").text(); check("CSV", '"受講 太郎",済み' in csv and csv.startswith("\ufeff"))
    # 改訂
    g.goto(f"{U}?p=revise&id={cid}"); g.fill("#body", doc.replace("20秒", "30秒").replace("# 火\n", "# 火\n消火器の前に物を置かない。\n")); press(g.locator("button", has_text="変わった所を見る")); check("先に見せる", "止める問題は 1問です" in T() and "直した 1行・足した 1行" in T()); shot(g, "revise"); press(g.locator("button[name=go]")); check("止めた", "1問を止めました" in T() and "元の行が変わったので" in T()); h.goto(U); check("止めているあいだ、済みのまま", "に済み" in S())
    g.locator(".rm").first.click(); g.locator(".card[id^=q] .src", has_text="手は30秒洗う").locator("xpath=ancestor::div[contains(@class,'card')]").locator("input[name=seen]").wait_for(); q = g.locator(".card[id^=q]", has_text="手は30秒洗う").first; check("新しい行から作り直した", q.count(), 1); q.locator("input[name=seen]").check(); press(q.locator("button", has_text="承認して"))
    h.goto(U); check("受け直しは1問", "変わった所の 1問だけ" in S()); press(h.locator("a", has_text="変わった所を読む")); check("前と今が並ぶ", h.locator(".old").inner_text() + h.locator(".new").first.inner_text(), "手は20秒洗う。手は30秒洗う。"); shot(h, "again_390"); press(h.locator("a", has_text="確認テストへ")); answer(h, True); press(h.locator("a.btn")); h.goto(U); check("第2版で済み", "に済み（第2版）" in S())
    # 手で足す・言い回しの直し・下見
    g.goto(f"{U}?p=q_edit&c={cid}"); g.select_option("#f_line_id", index=2); [g.fill("#f_" + k, v) for k, v in dict(q="手で書いた問題はどれですか？", correct="甲", w1="乙", w2="丙", w3="丙").items()]; press(g.locator("button[name=save]")); check("同じ選択肢は断る", "同じ選択肢" in T()); g.fill("#f_w3", "丁"); press(g.locator("button[name=save]")); check("手で足した", "手で書いた問題" in T() and "人が書いた" in T())
    g.goto(f"{U}?p=qs&id={cid}&s=open"); q = g.locator(".card[id^=q]", has_text="指輪").first; press(q.locator("a", has_text="直す")); g.fill("#f_q", "指輪のことを、言い回しだけ直した問題はどれですか？"); press(g.locator("button[name=save]")); q = g.locator(".card[id^=q]", has_text="言い回しだけ").first; q.locator("input[name=seen]").check(); press(q.locator("button", has_text="承認して")); h.goto(U); check("言い回しの直しは受け直しにならない", "に済み" in S())
    g.goto(f"{U}?p=learn&id={cid}"); check("下見", "下見です" in T()); g.goto(f"{U}?p=test&id={cid}"); g.locator("button.ch").first.click(); g.wait_for_load_state(); check("下見は記録しない", True); g.goto(f"{U}?p=progress&id={cid}"); check("下見で人数が増えない", "1／2人" in T())
    # 停止・別の置き場・CSRF・直接
    g.goto(U + "?p=users"); press(g.locator("td a", has_text="受講 太郎")); g.locator("#f_active").uncheck(); press(g.locator("button[name=save]")); h.goto(U); check("停止したらすぐ入れない", "合言葉" in S() and "始める" not in S()); g.goto(U + "?p=users"); press(g.locator("td a", has_text="管理 一")); g.select_option("#f_role", "learner"); press(g.locator("button[name=save]")); check("最後の管理は外せない", "管理の人がいなくなる" in T())
    g.goto(base + "/b/kkenshu.php"); check("別の会社には入っていない", "最初の1人" in T()); r = c.request.post(f"{U}?p=course_state&id={cid}", form={"to": "close"}); check("印の無い送信は断る", r.status, 400); check("作業の記録", True, "承認した" in (g.goto(U + "?p=settings") and T())); check("鍵は出ない", "local" in T(), False)
    for x in ("logout",): press(g.locator("footer button", has_text="ログアウト")); check("出られる", "に入る" in T())

def demo(b, base):
    U = base + "/kkenshu.php"; c, g = ctx(b); T = lambda: g.inner_text("body"); g.goto(U + "?p=courses"); check("研修3つ", g.locator("table tr").count(), 4); check("受け直しがいる", "受け直し" in T()); check("確認待ち2", "確認待ち 2問" in T()); check("noindex を出さない", "noindex" in g.content(), False); shot(g, "d_courses")
    for p in ("course&id=1", "qs&id=1", "qs&id=1&s=open", "pick&id=1", "progress&id=1", "progress&id=2", "version&id=1&v=2", "users", "depts", "settings", "course_edit&id=1", "learn&id=1"): g.goto(f"{U}?p={p}"); check(f"{p} が開く", "見つかりません" in T() or "Warning" in T() or "Fatal" in T(), False); shot(g, "d_" + re.sub(r"\W+", "_", p))
    g.goto(U + "?p=users_bulk"); check("デモで人は足せない", "見つかりません" in T())
    g.goto(U + "?p=revise&id=1"); g.click("#dn"); press(g.locator("button", has_text="変わった所を見る")); check("見本の改訂で3問止まる", "止める問題は 3問です" in T() and "直した 3行" in T()); shot(g, "d_revise"); press(g.locator("button[name=go]")); check("止めた3問", g.locator(".rm", has_text="AI に作り直して").count() >= 3); shot(g, "d_hold")
    c2, h = ctx(b, 390, 800); S = lambda: h.inner_text("body"); h.goto(U); press(h.locator("button[value=learner]")); check("受け直し1問", "変わった所の 1問だけ" in S()); shot(h, "d_home_390"); h.goto(U + "?p=learn&id=1"); check("変わった所", "10℃" in h.locator(".old").first.inner_text()); shot(h, "d_learn_390"); h.goto(U + "?p=test&id=1"); shot(h, "d_test_390"); press(h.locator("button.ch", has_text="受け取らずに店長へ知らせる")); press(h.locator("a.btn")); check("済み", "9問すべてに正解" in S())
    press(h.locator("button[value=staff]"));
    for p in ("courses", "course&id=1", "qs&id=1", "pick&id=1", "revise&id=1", "progress&id=1", "q_edit&id=11"): h.goto(f"{U}?p={p}"); shot(h, "d390_" + re.sub(r"\W+", "_", p))
    h.goto(U + "?as=learner"); check("入口から受講者で開ける", "見本 さくら" in S()); h.goto(U + "?p=qs&id=1&as=admin"); check("入口から作る側で開ける", "問題の確認" in S())
    if (ROOT / "demo/index.php").exists(): h.goto(base + "/index.php"); shot(h, "d_index_390"); g.goto(base + "/index.php"); shot(g, "d_index")

with sync_playwright() as p:
    b = p.chromium.launch(); 
    if A.plain: plain(b, A.plain)
    if A.demo: demo(b, A.demo)
    b.close()
print(f"NG {len(errors)}／{n[0]}" if errors else f"OK {n[0]}"); [print(" -", e) for e in errors]; sys.exit(bool(errors))
