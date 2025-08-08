// pages/balance/index.js
var netUtil = require("../../utils/netUtil.js");
const app = getApp()
Page({

  /**
   * 页面的初始数据
   */
  data: {
    statusHeight: app.globalData.statusBarHeight,
    currentIndex: 0,
    toolList:[
      {
        name: '全部',
        type: 0,
      },
      {
        name: '已抢单',
        type: 1,
      },
      {
        name: '待评价',
        type: 3,
      },
      {
        name: '待审核',
        type: 4,
      },
      {
        name: '已完成',
        type: 5,
      },
    ],
    orderList: [],
    page: 1,
    noMore: false
  },

  /**
   * 生命周期函数--监听页面加载
   */
  onLoad: function (options) {},
  copy(e){
    let item = e.currentTarget.dataset.item
    wx.setClipboardData({
      data: item.order_sn,
      success(res) {
        wx.showToast({
          title: '订单编号已复制',
          icon:'none'
        })
        wx.getClipboardData({
          success(res) {
            console.log(res.data) // data
          }
        })
      }
    })
  },
  goToUpload(e) {
    let item = e.currentTarget.dataset.item
    wx.navigateTo({
      url: '/pages/index/upload/index?order_id=' + item.order_id + "&order_sn=" + item.order_sn + "&type=" + item.type,
    })
  },
  goToUpload2(e) {
    let item = e.currentTarget.dataset.item
    wx.navigateTo({
      url: '/pages/index/uploadPing/index?order_id=' + item.order_id + "&type=" + item.type,
    })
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
        orderList: []
      })
    }
    netUtil.postRequest("index/orderList", {
      order_status: this.data.currentIndex,
      page: page,
      pcount: 10
    }).then(res => {
      let arr = this.data.orderList
      arr.push(...res.data)
      if (res.data.length < 10) {
        this.setData({
          noMore: true
        })
      }
      this.setData({
        orderList: arr,
        page: page
      })
    })
  },
  lookReason(e){
    let reason = e.currentTarget.dataset.reason
    wx.showModal({
      title: '查看原因',
      content: reason,
      showCancel: false,
      success(res) {
        if (res.confirm) {
          console.log('用户点击确定')
        }
      }
    })
  },
  giveUpOrder(e) {
    let order_id = e.currentTarget.dataset.orderid
    console.log(e.currentTarget.dataset)
    let that = this
    wx.showModal({
      title: '提示',
      content: '确认要放弃抢单?',
      success(res) {
        if (res.confirm) {
          netUtil.postRequest("index/giveUpOrder", {
            order_id: order_id
          }).then(res => {
            wx.showToast({
              title: '放弃成功',
            })
            setTimeout(() => {
              that.getDataList()
            }, 1000)
          })
        } else if (res.cancel) {
        }
      }
    })
  },
  changeItem(e){
    let item = e.currentTarget.dataset.item
    this.setData({
      currentIndex: item.type,
      noMore: false
    })
    this.getDataList()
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
    this.getDataList()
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