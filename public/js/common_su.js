$(function () {
    //点击全选复选框
    $('#checkAll').change(function () {
        $('.cCheck').prop('checked', $(this).prop('checked'));
    });
    //点击单个复选框
    $(".cCheck").click(function () {
        if ($(this).is(":checked")) {
            $(this).prop("checked", true);
        } else {
            $(this).prop("checked", false);
        }
        var newslist_size = $(".cCheck").length;
        $(".cCheck").each(function () {
            if (!$(this).prop("checked")) {
                newslist_size--;
            }
        });
        if (newslist_size == ($(".cCheck").length)) {
            $("#checkAll").prop("checked", true);
        } else {
            $("#checkAll").prop("checked", false);
        }
    });
});

//获取当前页面的URL（不含参数）
function getCurrentUrl(){
    var href = window.location.href;
    var url = '';
    if(href.indexOf('?') == -1){
        url = href;
    }else{
        url = href.split('?')[0];
    }
    return url;
}

function delseled2() {
    var checkedLi = $('.cCheck'),
        idArr = [],
        idstr = '';
    checkedLi.each(function (i, el) {
        if (el.checked) {
            idArr.push(el.value);
        }
    });
    idstr = idArr.toString();
    return idstr;
}


//日期选择器
if(document.getElementsByClassName("date").length > 0){
    $('.date').datetimepicker({
        format: 'YYYY-MM-DD',
        locale:'zh-cn',
        showTodayButton: true,
        sideBySide: true
    });
}

//页码居中
function pageCenter(now_page,page_num){
    now_page = parseInt(now_page);
    page_num = parseInt(page_num);
    var all_page = 5;
    var half_page = (all_page - 1)/2;
    var start_page = 1;
    var end_page = '';
    if(page_num - half_page > now_page){
        if(now_page - half_page >= 1){
            start_page = now_page - half_page;
            end_page = now_page + half_page;
        }else{
            start_page = 1;
            end_page = all_page;
        }
    }else{
        end_page = page_num;
        if(page_num - 2*half_page >= 1){
            start_page = page_num - 2*half_page;
        }else{
            start_page = 1;
        }
    }
    return [start_page,end_page];
}

//获取指定长度的随机字符串
function random_string(len) {
    len = len || 32;
    //var chars = 'ABCDEFGHJKMNPQRSTWXYZabcdefhijkmnprstwxyz2345678';
    var chars = 'abcdefhijkmnprstwxyz12345678';
    var maxPos = chars.length;
    var pwd = '';
    for (i = 0; i < len; i++) {
        pwd += chars.charAt(Math.floor(Math.random() * maxPos));
    }
    return pwd;
}
