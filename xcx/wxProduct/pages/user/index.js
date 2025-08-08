var netUtil = require("../../utils/netUtil.js");
const app = getApp()
Page({
  data: {
    statusHeight: app.globalData.statusBarHeight,
    user:{},
    isLogin: false,
    showGetPhone: false,
    token:'',
    session_key: '',
    image: wx.getStorageSync("settingData").advert_image,
  },
  onLoad(options){
    let userInfo = wx.getStorageSync("userInfo")
    this.setData({
      user: userInfo
    })
  },
  getUserInfoFun(e) {
    if (!e.detail.encryptedData){
      return
    }
    let that = this
    wx.login({
      success(res) {
        netUtil.postRequest("member/auth", {
          code: res.code
        }).then(data => {
          // wx.showToast({
          //   title: '登录成功',
          // })
          console.log(data)
          if (data.token){ // 说明已经注册
            let phone = wx.getStorageSync('phone')
            if (phone) {
              wx.setStorageSync('token', data.token)
              that.getUser()
            }else{
              that.setData({
                showGetPhone: true,
                session_key: data.data.session_key,
                token: data.token
              })
            }
          }else{
            that.register(data.data.session_key, e.detail.encryptedData, e.detail.iv)
          }
        })
      }
    })
  },
  register(session_key, encryptedData, iv) {
    let invite_userid = wx.getStorageSync("invite_userid")
    netUtil.postRequest("member/register", {
      session_key: session_key,
      encryptedData: encryptedData,
      iv: iv,
      invite_userid: invite_userid
    }).then(res => {
      this.setData({
        showGetPhone: true
      })
      this.setData({
        token: res.token,
        session_key: session_key
      })
      // wx.setStorageSync('token', res.token)
      // this.getUser()
    })
  },
  getUser() {
    netUtil.postRequest("member/personal", {}).then(res => {
      wx.setStorageSync("userInfo", res.data)
      this.setData({
        user: res.data,
      })
    })
  },
  getPhoneFun(e) {
    console.log(e)
    if (!e.detail.encryptedData) {
      return
    }
    this.getPhoneNumber(this.data.session_key, e.detail.encryptedData, e.detail.iv)
  },
  getPhoneNumber(session_key, encryptedData, iv) {
    netUtil.postRequest("member/phone", {
      session_key: session_key,
      encryptedData: encryptedData,
      iv: iv,
      token: this.data.token
    }).then(res => {
      this.setData({
        showGetPhone: false,
      })
      wx.setStorageSync('token', this.data.token)
      wx.setStorageSync('phone', res.phone)
      this.getUser()
    })
  },
  goVipCenter(e) {
    let token = wx.getStorageSync('token')
    if (!token) {
      wx.showToast({
        title: '请您先登录',
        icon: 'none',
      })
      return
    }
    if (this.data.user.level == 2) {
      let url = "/pages/menberCenter/plusVip/index"
      wx.navigateTo({
        url: url,
      })
    } else {
      let url = e.currentTarget.dataset.url
      wx.navigateTo({
        url: url,
      })
    }
    
  },
  godetail(e){
    let token = wx.getStorageSync('token')
    if (!token) {
      wx.showToast({
        title: '请您先登录',
        icon: 'none',
      })
      return
    }
    let url = e.currentTarget.dataset.url
    wx.navigateTo({
      url: url,
    })
  }
});
