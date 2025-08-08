// pages/balance/index.js
var netUtil = require("../../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    type: 1,// 1美团 2饿了么
    image: '',
    price:'',
    username:'',
    upUrl: [],
    order_sn:'',
    order_id:'',
    user: {}
  },

  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    let userInfo = wx.getStorageSync("userInfo")
    let settingData = wx.getStorageSync("settingData")
    this.setData({
      order_id: options.order_id,
      order_sn: '',
      user: userInfo,
      type: options.type,
      username: options.type == 1 ? userInfo.meituan_name : userInfo.elem_name,
      image: options.type == 1 ? settingData.order_pingjian_image : settingData.order_pingjian_image_elm
    })
  },
  pingjian() {
    // if (this.data.image) {
    //   wx.previewImage({
    //     current: this.data.image,
    //     urls: [this.data.image],
    //   })
    // } else {
    //   console.log(111)
    // }
    if(this.data.upUrl.length > 0){
      wx.previewImage({
        current: this.data.upUrl[0],
        urls: this.data.upUrl,
      })
    }else{
      wx.previewImage({
        current: this.data.image,
        urls: [this.data.image],
      })
    }
  },
  orderChange(e){
    e.detail = e.detail.replace(/\s*/g, '');
    this.setData({
      order_sn: e.detail
    })
  },
  priceChange(e) {
    this.setData({
      price: e.detail
    })
  },
  goSetUsername() {
    if (this.data.username){
      return
    }
    wx.navigateTo({
      url: '/pages/setUserName/index?type=' + this.data.type
    })
  },
  onClickLeft() {
    wx.navigateBack()
  },
  uploadFun() {
    let that = this
    let name = this.data.user.nickname + "的评价图" + new Date().getTime()
    wx.chooseImage({
      count: 2,
      success(res) {
        const tempFilePaths = res.tempFilePaths
        tempFilePaths.forEach(el=>{
          netUtil.uploadFileFun('common/upload', {
            filePath: el,
          }, name).then(res => {
            console.log(res)
            wx.showToast({
              title: '上传成功',
            })
            let arr = that.data.upUrl
            arr.push(res.url)
            that.setData({
              upUrl: arr,
              image:arr[0]
            })
          })
        })
      }
    })
  },
  preImg() {
    wx.previewImage({
      current:this.data.upUrl[0],
      urls: this.data.upUrl
    })
  },
  submit() {
    if (!this.data.username) {
      wx.showToast({
        title: '请选择用户名',
        icon: 'none'
      })
      return
    }
    if (!this.data.order_sn) {
      wx.showToast({
        title: '请填写订单编号',
        icon: 'none'
      })
      return
    }

    let isTrue = /^[0-9a-zA-Z]*$/g.test(this.data.order_sn)
    if (!isTrue) {
      wx.showToast({
        title: '订单编号只能输入字母和数字',
        icon: 'none'
      })
      this.setData({
        order_sn: ''
      })
      return
    }
    if (!this.data.price) {
      wx.showToast({
        title: '请填写订单金额',
        icon: 'none'
      })
      return
    }
    if (!this.data.upUrl.length) {
      wx.showToast({
        title: '请先上传凭证截图',
        icon: 'none'
      })
      return
    }
    netUtil.postRequest("index/uploadInfoVoucher", {
      order_id: this.data.order_id,
      third_order_sn: this.data.order_sn,
      third_amount: this.data.price,
      third_name: this.data.username,
      third_order_image: this.data.upUrl
    }).then(res => {
      wx.showToast({
        title: '提交成功',
      })
      setTimeout(() => {
        wx.navigateBack()
      }, 800)
    })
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
    let userInfo = wx.getStorageSync("userInfo")
    this.setData({
      user: userInfo,
      username: this.data.type == 1 ? userInfo.meituan_name : userInfo.elem_name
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