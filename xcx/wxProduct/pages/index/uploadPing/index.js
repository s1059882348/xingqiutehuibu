// pages/balance/index.js
var netUtil = require("../../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    user:{},
    upUrl:'',
    image:'',
  },

  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    let userInfo = wx.getStorageSync("userInfo");
    let settingData = wx.getStorageSync("settingData");
    this.setData({
      order_id: options.order_id,
      user: userInfo,
      image: options.type == 1 ? settingData.comment_pingjian_image : settingData.comment_pingjian_image_elm
    })
  },
  pingjian() {
    if (this.data.image) {
      wx.previewImage({
        current: this.data.image,
        urls: [this.data.image],
      })
    } else {
      console.log(111)
    }
  },
  onClickLeft() {
    wx.navigateBack()
  },
  uploadFun() {
    let that = this
    let name = this.data.user.nickname + "的评价图"+ new Date().getTime()
    wx.chooseImage({
      count: 1,
      success(res) {
        const tempFilePaths = res.tempFilePaths
        netUtil.uploadFileFun('common/upload', {
          filePath: tempFilePaths[0],
        }, name).then(res => {
          wx.showToast({
            title: '上传成功',
          })
          that.setData({
            upUrl: res.url,
            image: res.url
          })
        })
      }
    })
  },
  preImg() {
    wx.previewImage({
      current: this.data.upUrl,
      urls: [this.data.upUrl]
    })
  },
  submit() {
    if (!this.data.upUrl){
      wx.showToast({
        title: '请先上传评价截图',
        icon: 'none'
      })
      return
    }
    netUtil.postRequest("index/uploadCommentVoucher", {
      order_id: this.data.order_id,
      third_comment_image: this.data.upUrl
    }).then(res => {
      wx.showToast({
        title: '提交成功',
      })
      setTimeout(() => {
        wx.navigateBack()
      },800)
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