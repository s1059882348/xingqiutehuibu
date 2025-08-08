const formatTime = date => {
  const year = date.getFullYear()
  const month = date.getMonth() + 1
  const day = date.getDate()
  const hour = date.getHours()
  const minute = date.getMinutes()
  const second = date.getSeconds()

  return [year, month, day].map(formatNumber).join('/') + ' ' + [hour, minute, second].map(formatNumber).join(':')
}


const formatNumber = n => {
  n = n.toString()
  return n[1] ? n : '0' + n
}

const debounce = (func, wait) => {
  let timeout = null;
  return function() {
    let _this = this;
    let args = arguments;
    if (timeout) {
      clearTimeout(timeout)
    }
    timeout = setTimeout(() => {
      func.apply(_this, args)

    }, wait)

  }
}
const isPhone = function(str) {
  var reg = /^0\d{2,3}-?\d{7,8}$/;
  return reg.test(str);
}
const isMobile = function(str) {
  var reg = /^(13|14|15|18|17)[0-9]{9}$/;
  return reg.test(str);
}
const isTel = function(tel) {
  return isMobile(tel) || isPhone(tel)
}
const isPostCode = function(str) {
  var pattern = /^[0-9]{6}$/;
  var flag = pattern.test(str);
  if (!flag) {
    return false;
  }
}
module.exports = {
  formatTime: formatTime,
  debounce: debounce,
  isPhone: isPhone,
  isMobile: isMobile,
  isTel: isTel,
  isPostCode: isPostCode
}