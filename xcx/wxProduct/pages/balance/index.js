// pages/balance/index.js
var netUtil = require("../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    price: 0,
    user:{},
    isFaild: false,
    showAlert: false,
    setting:{},
    inputPrice:''
  },

  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    
  },
  goDetail() {
    wx.navigateTo({
      url: '/pages/balance/detail/index',
    })
  },
  getUser() {
    netUtil.postRequest("member/personal", {}).then(res => {
      wx.setStorageSync("userInfo", res.data)
      this.setData({
        user: res.data,
        price: res.data.finance - 0
      })
    })
  },
  getMoney() {
    let setting = wx.getStorageSync('settingData')
    if (this.data.price < setting.start_money) {
      wx.showToast({
        title: '余额需要大于' + setting.start_money + '才能提现哦',
        icon: 'none'
      })
      return
    }
    let that = this
    this.setData({
      showAlert: true
    })
  },
  onChange(event) {
    // event.detail 为当前输入的值
    if (event.detail >this.data.price){
      wx.showToast({
        title: '提现的金额不能大于余额，请重新输入',
        icon:'none'
      })
      this.setData({
        inputPrice: ""
      })
      return
    }
    this.setData({
      inputPrice: event.detail
    })
  },
  onClose() {
    this.setData({
      showAlert: false
    })
  },
  getMoneyFun() {
    if (this.data.inputPrice == ''){
      wx.showToast({
        title: '请输入提现金额',
        icon: 'none'
      })
      this.setData({
        showAlert: true
      })
      return
    }
    netUtil.postRequest("member/withdraw", {
      money: this.data.inputPrice
    }).then(res => {
      wx.showToast({
        title: '已提出申请',
      })
      this.getUser()
    },e=>{
      this.setData({
        isFaild: true
      })
    })
  },


  onClickLeft() {
    wx.navigateBack()
  },

  /**
   * 生命周期函数--监听页面初次渲染完成
   */
  onReady: function () {

  },

  /**
   * 生命周期函数--监听页面显示
   */
  onShow: function () {
    this.getUser()
    let setting = wx.getStorageSync('settingData')
    this.setData({
      setting: setting
    })
  },

  /**
   * 生命周期函数--监听页面隐藏
   */
  onHide: function () {

  },

  /**
   * 生命周期函数--监听页面卸载
   */
  onUnload: function () {

  },

  /**
   * 页面相关事件处理函数--监听用户下拉动作
   */
  onPullDownRefresh: function () {

  },

  /**
   * 页面上拉触底事件的处理函数
   */
  onReachBottom: function () {

  },

  /**
   * 用户点击右上角分享
   */
  onShareAppMessage: function () {

  }
})