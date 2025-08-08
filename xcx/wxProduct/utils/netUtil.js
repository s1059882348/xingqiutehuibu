/**
 * 供外部post请求调用
 */
const app = getApp()

function post(url, params = {}, hasLoading = true) {
  return request(url, params, "POST", hasLoading);
}

/**
globalDataglobalData * 供外部get请求调用
 */
function get(url, params = {}, hasLoading = true) {
  return request(url, params, "GET", hasLoading);
}

// 上传操作
function uploadFileFun(url, params = {},name) {
  return uploadFile(url, params,name)
}

function request(url, params, method, hasLoading) {
  return new Promise((resolve, reject) => {
    if (hasLoading) {
      wx.showLoading({
        mask: true,
        title: '加载中...',
      })
    }
    const app = getApp()
    //  加载中的停留不小于500ms
    // setTimeout(function() {
    var reqUrl = app.globalData.debug ? app.globalData.debuge_page_url + url : app.globalData.page_url + url
    wx.request({
      url: reqUrl,
      data: dealParams(params),
      method: method,
      success: function(res) {},
      fail: function(error) {},
      complete: function(res) {
        wx.hideLoading()
        if (res.data.error_code == 0) {
          resolve(res.data)
        } else if (res.data.error_code == 1001) {
          wx.setStorageSync("userInfo", {})
          wx.showToast({
            title: '您没有登录,请去我的页面授权登录',
            icon: 'none',
            duration: 2000,
            mask: true,
            success: function(res) {
              wx.reLaunch({
                url: '/pages/user/index'
              })
            },
          })
        } else {
          // 统一处理其他错误
          wx.showToast({
            title: res.data.error_msg,
            icon: 'none',
            duration: 2000
          })
        }
      }
    })
    // }, 500)
  })
}

// 上传操作请求分装
function uploadFile(url, params, name) {
  const app = getApp()
  return new Promise((resolve, reject) => {
    wx.showLoading({
      title: '加载中...',
    })
    setTimeout(function() {
      wx.uploadFile({
        url: app.globalData.debug ? app.globalData.debuge_flie_url + url : app.globalData.flie_url + url,
        formData: dealParams(params.formData),
        filePath: params.filePath,
        name: name,
        success: function(res) {},
        fail: function(error) {},
        complete: function (res) {
          console.log(res)
          var res = JSON.parse(res.data)
          wx.hideLoading()
          if (res.error_code == 0) {
            resolve(res.data)
          } else {
            // 统一处理其他错误
            wx.showToast({
              title: res.error_msg,
              icon: 'none',
              duration: 2000
            })
          }
        }
      })
    }, 500)
  })
}

/**
 * function: 根据需求处理请求参数：添加固定参数配置等
 * @params 请求参数
 */
function dealParams(params) {
  return {
    token: wx.getStorageSync("token"),
    ...params,
  };
}

module.exports = {
  postRequest: post,
  getRequest: get,
  uploadFileFun: uploadFileFun
}