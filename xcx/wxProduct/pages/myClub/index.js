// pages/index/detail/index.js
var netUtil = require("../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    header: {
      title: '我的特惠圈',
    },
    userList: [
     
    ],
    user:{},
    all_income: '',
    yesterday_income: ''
  },

  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {
    console.log(options)
    let userInfo = wx.getStorageSync("userInfo")
    this.setData({
      user: userInfo
    })
    this.getDataList()
  },
  pingjian() {
    let settingData = wx.getStorageSync("settingData")
    if (settingData.tehuibu_image) {
      wx.previewImage({
        current: settingData.tehuibu_image,
        urls: [settingData.tehuibu_image],
      })
    } else {
      wx.showToast({
        title: '暂无图片',
        icon:'none'
      })
    }
  },
  reflashData() {
    if (this.data.noMore) {
      return
    }
    let page = this.data.page
    page++
    this.getDataList(page)
  },
  getDataList(page) {
    page = page || 1
    if (page == 1) {
      this.setData({
        userList: []
      })
    }
    netUtil.postRequest("member/myTehui", {
      page: page,
      pcount: 20
    }).then(res => {
      let arr = this.data.userList
      arr.push(...res.data)
      if (res.data.length < 20) {
        this.setData({
          noMore: true
        })
      }
      console.log(arr)
      this.setData({
        userList: arr,
        all_income: res.all_income,
        yesterday_income: res.yesterday_income,
        page:page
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
  onShareAppMessage: function (res) {
    let userInfo = wx.getStorageSync("userInfo")
    let url = '/pages/index/index'
    if (userInfo.userid) {
      url = url + "?user_id=" + userInfo.userid
    }
    if (res.from === 'button') {
      console.log(res.target)
    }
    return {
      title: "星球特惠部小程序",
      path: url,
      success: function (res) {
        console.log('成功', res)
      }
    }
  },
})